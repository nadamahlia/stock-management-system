<?php

return [

    // Allowed "rows per page" values. Anything else is rejected with HTTP 422.
    'per_page_options' => [10, 25, 50, 100],

    'default_per_page' => 25,

    // Above this number of rows, exports are streamed in chunks instead of built in memory.
    'export_stream_threshold' => (int) env('DATATABLE_EXPORT_STREAM_THRESHOLD', 5000),

    // Chunk size used when streaming exports or running bulk actions on "all filtered results".
    'chunk_size' => 500,

];
