<?php

/** One group in the platform report. Only requested columns are populated. */
final class PlatformStats
{
    public ?string $cpu = null;
    public ?string $os = null;
    public string $cpuname = '';
    public string $cpuimage = '';
    public string $osname = '';
    public string $osimage = '';
    public ?string $ver = null;
    public ?string $first = null;
    public ?string $last = null;
    public ?float $yesterday = null;
    public ?float $total = null;
}
