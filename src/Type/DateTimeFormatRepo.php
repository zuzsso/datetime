<?php

declare(strict_types=1);

namespace DateAndTime\Type;

use RuntimeException;

final class DateTimeFormatRepo
{
    public final const string MYSQL_DATE_FORMAT = 'Y-m-d';
    public final const string MYSQL_DATE_TIME_FORMAT = 'Y-m-d H:i:s';
    public final const string ISO_UTC_FORMAT = 'Y-m-d\TH:i:s\Z';
    public final const string UNIX_TIMESTAMP_MILLISECONDS = 'Uv';
    public final const string ISO_8601 = 'Y-m-d\TH:i:sO';
    public final const string DATE_TIME_COMPACT = 'YmdHis';
    public final const string UNIX_TIMESTAMP_MICRO_SECONDS = 'U.u';

    private function __construct()
    {
        // Strictly non instantiable
        throw new RuntimeException("Not meant to be instantiable");
    }
}
