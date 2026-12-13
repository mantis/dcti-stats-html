<?php
/**
 * One row of the stats_team table, with real types. Built by DB::query_first_as(): Postgres sends strings,
 * PHP coerces them to these property types. The defaults are the values of a new, empty team, and let a row
 * with only some columns (list queries) be copied in by Team::explode().
 */
final class TeamRow
{
    public int $team = 0;
    public int $listmode = 0;
    public ?string $password = null;
    public ?string $created = null;
    public string $name = '';
    public ?string $url = '';
    public ?string $contactname = null;
    public ?string $contactemail = null;
    public ?string $logo = '';
    public ?string $showmembers = 'YES';
    public ?string $showpassword = '';
    public ?string $description = '';
}
