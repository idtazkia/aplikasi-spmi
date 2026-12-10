<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * DB testing (lihat .env.testing + phpunit.xml) adalah MySQL `spmi_testing`, klon
 * schema+data dari dev DB `spmi_tazkia` via mysqldump — BUKAN SQLite in-memory
 * (migrate:fresh gagal di SQLite krn ada migrasi raw SQL MySQL-spesifik, mis.
 * ALTER ... MODIFY COLUMN) & BUKAN migrate:fresh di MySQL juga (ada migrasi data
 * lama yg urutan timestamp-nya terbalik dgn migrasi schema yg didahuluinya —
 * cuma "selamat" di prod krn sejarah deploy riilnya beda urutan dari nama file).
 * DatabaseTransactions (bukan RefreshDatabase) krn schema sudah benar & tetap;
 * tiap test cukup dibungkus transaksi + rollback, tak perlu migrate ulang.
 */
abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;
}
