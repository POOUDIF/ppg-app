<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;

class TestFTP extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ftp:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test connection to ftp server';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $result = $this->checkFtp(env('FTP_HOST'), env('FTP_USERNAME'), env('FTP_PASSWORD'), env('FTP_PORT'));
            if ($result) {
                $this->info('Connection Successfull');
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
            $this->error($error);
        }
    }


    private function checkFtp($host, $username, $password, $port = 21, $timeout = 90)
    {
        $con = ftp_connect($host, $port, $timeout);
        if (false === $con) {
            $message = 'Unable to connect to FTP Server.';
            $this->alert($message);
            throw new Exception($message);
        }
        $loggedIn = ftp_login($con,  $username,  $password);
        ftp_close($con);
        if (true === $loggedIn) {
            return true;
        } else {
            $message = 'Unable to log in.';
            $this->alert($message);
            throw new Exception($message);
        }
    }
}
