<?php

namespace MyTraceLight\Laravel\Features\Storage;

trait CloudFilesystemDecorator
{
    use FilesystemDecorator;

    public function url($path)
    {
        return $this->withMyTraceLight(__FUNCTION__, func_get_args(), $path, compact('path'));
    }
}
