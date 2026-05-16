<?php

abstract class Logger
{
    const LEVEL_DEBUG = 'DEBUG';
    const LEVEL_INFO = 'INFO';
    const LEVEL_WARNING = 'WARNING';
    const LEVEL_ERROR = 'ERROR';

    protected $logLevel = self::LEVEL_INFO;
    protected $levels = [
        self::LEVEL_DEBUG => 0,
        self::LEVEL_INFO => 1,
        self::LEVEL_WARNING => 2,
        self::LEVEL_ERROR => 3,
    ];

    public function setLogLevel($level)
    {
        if (isset($this->levels[$level])) {
            $this->logLevel = $level;
        }
    }

    public function debug($message)
    {
        $this->log(self::LEVEL_DEBUG, $message);
    }

    public function info($message)
    {
        $this->log(self::LEVEL_INFO, $message);
    }

    public function warning($message)
    {
        $this->log(self::LEVEL_WARNING, $message);
    }

    public function error($message)
    {
        $this->log(self::LEVEL_ERROR, $message);
    }

    protected function shouldLog($level)
    {
        return isset($this->levels[$level]) &&
               isset($this->levels[$this->logLevel]) &&
               $this->levels[$level] >= $this->levels[$this->logLevel];
    }

    abstract protected function log($level, $message);
}
