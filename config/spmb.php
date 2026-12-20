<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Organizer
    |--------------------------------------------------------------------------
    |
    | SPMB is run for every SMP in the regency. The organizer heads the
    | registration slip and the public pages.
    |
    */

    'organizer' => env('SPMB_ORGANIZER', 'Dinas Pendidikan dan Kebudayaan Kabupaten Kutai Timur'),

    'regency' => env('SPMB_REGENCY', 'Kutai Timur'),

    /*
    |--------------------------------------------------------------------------
    | Help desk
    |--------------------------------------------------------------------------
    |
    | Contacts shown on the help page and in the registration form. Leave a
    | value empty to hide it. WhatsApp is written as 08… or 62….
    |
    */

    'help' => [
        'whatsapp' => env('SPMB_HELP_WHATSAPP'),
        'phone' => env('SPMB_HELP_PHONE'),
        'email' => env('SPMB_HELP_EMAIL'),
        'hours' => env('SPMB_HELP_HOURS', 'Senin–Jumat, 08.00–15.00 WITA'),
        'address' => env('SPMB_HELP_ADDRESS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | School choices
    |--------------------------------------------------------------------------
    |
    | How many destination schools an applicant may list, in order of
    | preference. Selection tries the first choice first, then the next.
    |
    */

    'max_school_choices' => (int) env('SPMB_MAX_SCHOOL_CHOICES', 3),

    /*
    |--------------------------------------------------------------------------
    | File storage
    |--------------------------------------------------------------------------
    |
    | Disk for applicant files and school images. Use a private S3/MinIO disk
    | in production so files survive server changes and can be backed up.
    |
    */

    'disk' => env('SPMB_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Registration number
    |--------------------------------------------------------------------------
    |
    | Numbers look like 2027-01-0001: year, channel code, sequence. The codes
    | replace the "kode awal daring/luring" setting of the old application.
    |
    */

    'registration_number_codes' => [
        'daring' => env('SPMB_ONLINE_CODE', '01'),
        'luring' => env('SPMB_OFFLINE_CODE', '02'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Applicant files are stored on the private disk above. Photos may be
    | large because phone cameras take big pictures: the browser shrinks them
    | before upload, and the server scales anything wider or taller than
    | max_image_dimension down and re-saves it as JPEG. PDFs are stored as
    | they are, so they keep a smaller limit.
    |
    */

    'upload_max_kilobytes' => (int) env('SPMB_UPLOAD_MAX_PDF_KB', 2048),

    'upload_max_image_kilobytes' => (int) env('SPMB_UPLOAD_MAX_IMAGE_KB', 10240),

    'max_image_dimension' => 1600,

    /*
    |--------------------------------------------------------------------------
    | Report grades
    |--------------------------------------------------------------------------
    */

    'grade_semesters' => 5,

    /*
    |--------------------------------------------------------------------------
    | Guardian choices
    |--------------------------------------------------------------------------
    */

    'educations' => ['Tidak sekolah', 'SD/sederajat', 'SMP/sederajat', 'SMA/sederajat', 'D1', 'D2', 'D3', 'D4/S1', 'S2', 'S3'],

    'occupations' => ['Tidak bekerja', 'Petani', 'Nelayan', 'Buruh', 'Karyawan swasta', 'PNS/ASN', 'TNI/Polri', 'Wiraswasta', 'Pedagang', 'Pensiunan', 'Lainnya'],

    'incomes' => ['Tidak berpenghasilan', '< Rp1.000.000', 'Rp1.000.000 – Rp1.999.999', 'Rp2.000.000 – Rp4.999.999', 'Rp5.000.000 – Rp20.000.000', '> Rp20.000.000'],

    'transportations' => ['Jalan kaki', 'Sepeda', 'Sepeda motor', 'Mobil pribadi', 'Antar jemput', 'Angkutan umum', 'Lainnya'],

];
