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
    | Applicant files are stored on the private disk above. Images wider or
    | taller than max_image_dimension are scaled down and re-saved as JPEG.
    |
    */

    'upload_max_kilobytes' => 2048,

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
