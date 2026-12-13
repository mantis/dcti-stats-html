<?php
/**
 * One row of the stats_participant table, with real types. Built by DB::query_first_as(): Postgres sends
 * strings, PHP coerces them to these property types. The defaults are the values of an empty participant, and
 * let a row with only some columns (list queries) be copied in with fromObject().
 */
final class ParticipantRow
{
    use RowFromObject;

    public int $id = 0;
    public int $listmode = 0;
    public int $nonprofit = 0;
    public ?int $retire_to = null;
    public ?string $retire_date = null;
    public ?string $created = null;
    public int $dem_yob = 0;
    public int $dem_heard = 0;
    public int $dem_motivation = 0;
    public ?string $dem_gender = null;
    public string $email = '';
    public string $password = '';
    public string $contact_name = '';
    public string $contact_phone = '';
    public string $motto = '';
    public ?string $dem_country = null;
    /** set by the list queries that show a public name */
    public string $display_name = '';
}
