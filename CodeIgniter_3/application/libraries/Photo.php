<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Prepares uploaded photos. Drawing the picture again leaves out everything
 * hidden in the file, such as where it was taken.
 */
class Photo {

    const MAX_MB     = 10;
    const MAX_WIDTH  = 1280;
    const MAX_PIXELS = 64000000; // larger pictures would need too much memory

    const TYPES = [IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];

    /** Clean, turn and resize the photo in place. False if it cannot be used. */
    public function prepare($path) {
        $size = @getimagesize($path);
        $type = $size && isset(self::TYPES[$size[2]]) ? self::TYPES[$size[2]] : null;
        if (!$type || $size[0] * $size[1] > self::MAX_PIXELS) {
            return false;
        }
        if (!function_exists("imagecreatefrom$type") || !function_exists('exif_read_data')) {
            log_message('error', 'Photos cannot be uploaded: turn on the PHP extensions gd and exif.');
            return false;
        }

        $this->allow_memory(512);
        $image = @call_user_func("imagecreatefrom$type", $path);
        if (!$image) {
            return false;
        }
        // Cameras do not write GIFs, and saving one again would stop it moving.
        if ($type === 'gif' && $size[0] <= self::MAX_WIDTH) {
            return true;
        }

        $turn = $type === 'jpeg' ? $this->orientation($path) : 1;
        $image = $this->resize($image, $turn >= 5);
        $image = $this->turn_upright($image, $turn);
        imagesavealpha($image, true);

        switch ($type) {
            case 'jpeg': return imagejpeg($image, $path, 88);
            case 'png':  return imagepng($image, $path, 6);
            default:     return imagegif($image, $path);
        }
    }

    /** How the camera was held: 1 is upright, 5 to 8 are on their side. */
    private function orientation($path) {
        $data = @exif_read_data($path);
        $value = isset($data['Orientation']) ? (int) $data['Orientation'] : 1;
        return $value >= 1 && $value <= 8 ? $value : 1;
    }

    private function resize($image, $sideways) {
        $width  = imagesx($image);
        $height = imagesy($image);
        $shown_width = $sideways ? $height : $width;
        if ($shown_width <= self::MAX_WIDTH) {
            return $image;
        }

        $scale = self::MAX_WIDTH / $shown_width;
        $new_width  = max(1, (int) round($width * $scale));
        $new_height = max(1, (int) round($height * $scale));
        $smaller = imagecreatetruecolor($new_width, $new_height);
        imagealphablending($smaller, false); // copy transparency as it is
        imagecopyresampled($smaller, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        return $smaller;
    }

    private function turn_upright($image, $orientation) {
        $degrees = [3 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90]; // anticlockwise
        if (isset($degrees[$orientation])) {
            $image = imagerotate($image, $degrees[$orientation], 0);
        }
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }
        return $image;
    }

    private function allow_memory($megabytes) {
        // Limits look like 128M or 1G; -1 means no limit.
        $limit = ini_get('memory_limit');
        $units = ['K' => 1 / 1024, 'M' => 1, 'G' => 1024];
        $unit  = strtoupper(substr($limit, -1));
        $now   = isset($units[$unit]) ? (float) $limit * $units[$unit] : (float) $limit / 1048576;
        if ($limit !== '-1' && $now < $megabytes) {
            @ini_set('memory_limit', $megabytes . 'M');
        }
    }
}
