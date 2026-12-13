<?php
/**
 * Adds fromObject() to a row class: copies the columns a fetched row has (it may have only some, or extra
 * columns from a join) into a new instance. Values are coerced to the property types (NULL into a
 * non-nullable property throws).
 */
trait RowFromObject
{
    /**
     * @param \stdClass $obj  a row from DB::fetch_object().
     * @return static
     */
    public static function fromObject(\stdClass $obj): static
    {
        $row = new static();
        foreach (get_object_vars($obj) as $col => $value) {
            if (property_exists($row, $col)) $row->$col = $value;
        }
        return $row;
    }
}
