<?php
/** A pretend mail server for the tests: smtp.php <port> <file>. Saves every email to the file. */
$server = stream_socket_server("tcp://127.0.0.1:$argv[1]");
while ($client = stream_socket_accept($server, -1)) {
    fwrite($client, "220 test\r\n");
    while (($line = fgets($client)) !== false) {
        $command = strtoupper(substr($line, 0, 4));
        if ($command === 'DATA') {
            fwrite($client, "354 go on\r\n");
            while (($line = fgets($client)) !== false && rtrim($line) !== '.') {
                file_put_contents($argv[2], $line, FILE_APPEND);
            }
        }
        fwrite($client, $command === 'QUIT' ? "221 bye\r\n" : "250 ok\r\n");
        if ($command === 'QUIT') {
            break;
        }
    }
    fclose($client);
}
