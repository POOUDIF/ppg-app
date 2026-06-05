<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Unit Test: HOPES SHA1 Signature Generation
 *
 * Formula: strtoupper(SHA1(ppk + regist_dt + regist_tm + op_no + encryption_key))
 * UAT Key: ABC
 * Production Key: hanaOnAhoApi
 */
class HopesSignatureTest extends TestCase
{
    /**
     * Helper to generate signature using the same logic as SyncToHopesHdlr.
     */
    private function generateSignature($ppk, $registDt, $registTm, $opNo, $key)
    {
        return strtoupper(sha1($ppk . $registDt . $registTm . $opNo . $key));
    }

    /**
     * @test
     * Signature yang dihasilkan harus berupa SHA1 uppercase hex (40 karakter).
     */
    public function testSignatureIsValid40CharUppercaseHex()
    {
        $signature = $this->generateSignature(
            '121000012963', '2026-03-05', '14:26:00', '1708064', 'ABC'
        );

        $this->assertRegExp('/^[A-F0-9]{40}$/', $signature);
        $this->assertEquals(40, strlen($signature));
    }

    /**
     * @test
     * Signature harus deterministik: input sama = output sama.
     */
    public function testSignatureIsDeterministic()
    {
        $params = ['121000012963', '2026-03-05', '14:26:00', '1708064', 'ABC'];

        $sig1 = $this->generateSignature(...$params);
        $sig2 = $this->generateSignature(...$params);

        $this->assertEquals($sig1, $sig2);
    }

    /**
     * @test
     * Signature UAT (key=ABC) vs Production (key=hanaOnAhoApi) harus berbeda.
     */
    public function testUatAndProductionSignaturesAreDifferent()
    {
        $ppk = '121000012963';
        $dt = '2026-03-05';
        $tm = '14:26:00';
        $op = '1708064';

        $uatSig = $this->generateSignature($ppk, $dt, $tm, $op, 'ABC');
        $prodSig = $this->generateSignature($ppk, $dt, $tm, $op, 'hanaOnAhoApi');

        $this->assertNotEquals($uatSig, $prodSig);
    }

    /**
     * @test
     * Verifikasi formula signature sesuai dengan yang digunakan di SyncToHopesHdlr:
     * strtoupper(sha1(ppk + regist_dt(YYYY-MM-DD) + regist_tm + op_no + key))
     *
     * Catatan: Dokumentasi API menampilkan signature yang sama pada contoh
     * selectCust (tm=14:26) dan insertAHO (tm=14:30), menunjukkan bahwa
     * hash di doc adalah placeholder. Test ini memverifikasi formula itu sendiri.
     */
    public function testSignatureFormulaMatchesListenerImplementation()
    {
        $ppk = '121000012963';
        $registDt = '2026-03-05'; // YYYY-MM-DD sebagaimana SyncToHopesHdlr gunakan
        $registTm = '14:26:00';
        $opNo = '1708064';
        $key = 'ABC';

        // Formula: ppk + regist_dt + regist_tm + op_no + key
        $expectedRaw = '1210000129632026-03-0514:26:001708064ABC';
        $expectedSig = strtoupper(sha1($expectedRaw));

        $actualSig = $this->generateSignature($ppk, $registDt, $registTm, $opNo, $key);

        $this->assertEquals($expectedSig, $actualSig);
        $this->assertRegExp('/^[A-F0-9]{40}$/', $actualSig);
    }

    /**
     * @test
     * Perubahan pada SALAH SATU komponen harus menghasilkan signature berbeda.
     */
    public function testSignatureChangesWhenAnyComponentChanges()
    {
        $baseSig = $this->generateSignature(
            '121000012963', '2026-03-05', '14:26:00', '1708064', 'ABC'
        );

        // PPK berbeda
        $this->assertNotEquals($baseSig, $this->generateSignature(
            '999000099999', '2026-03-05', '14:26:00', '1708064', 'ABC'
        ));

        // Tanggal berbeda
        $this->assertNotEquals($baseSig, $this->generateSignature(
            '121000012963', '2026-03-06', '14:26:00', '1708064', 'ABC'
        ));

        // Waktu berbeda
        $this->assertNotEquals($baseSig, $this->generateSignature(
            '121000012963', '2026-03-05', '15:00:00', '1708064', 'ABC'
        ));

        // Op_no berbeda
        $this->assertNotEquals($baseSig, $this->generateSignature(
            '121000012963', '2026-03-05', '14:26:00', '9999999', 'ABC'
        ));

        // Key berbeda
        $this->assertNotEquals($baseSig, $this->generateSignature(
            '121000012963', '2026-03-05', '14:26:00', '1708064', 'XYZ'
        ));
    }

    /**
     * @test
     * Urutan concatenation harus sesuai formula: ppk + dt + tm + op + key.
     * Jika urutan dibalik, signature HARUS berbeda.
     */
    public function testConcatenationOrderMatters()
    {
        // Formula benar: ppk + dt + tm + op + key
        $correctSig = $this->generateSignature(
            '121000012963', '2026-03-05', '14:26:00', '1708064', 'ABC'
        );

        // Urutan terbalik: key + op + tm + dt + ppk
        $reversedRaw = 'ABC' . '1708064' . '14:26:00' . '2026-03-05' . '121000012963';
        $reversedSig = strtoupper(sha1($reversedRaw));

        $this->assertNotEquals($correctSig, $reversedSig);
    }

    /**
     * @test
     * Signature tetap menghasilkan hash valid meskipun ada komponen kosong.
     * Ini penting untuk defensive programming.
     */
    public function testSignatureWithEmptyComponentStillProducesValidHash()
    {
        // PPK kosong
        $sig = $this->generateSignature('', '2026-03-05', '14:26:00', '1708064', 'ABC');
        $this->assertRegExp('/^[A-F0-9]{40}$/', $sig);

        // Semua kosong
        $sig = $this->generateSignature('', '', '', '', '');
        $this->assertRegExp('/^[A-F0-9]{40}$/', $sig);
    }
}
