ALTER TABLE pengajuan_adopsi
    ADD COLUMN kondisi_rumah VARCHAR(30) NULL AFTER tanggal_pengajuan,
    ADD COLUMN penghasilan_bulanan VARCHAR(30) NULL AFTER kondisi_rumah,
    ADD COLUMN pemahaman_perawatan TEXT NULL AFTER penghasilan_bulanan,
    ADD COLUMN rencana_kucing VARCHAR(20) NULL AFTER pemahaman_perawatan,
    ADD COLUMN bersedia_dokter_hewan TINYINT(1) NULL AFTER rencana_kucing;
