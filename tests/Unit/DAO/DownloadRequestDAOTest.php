<?php
/**
 * DownloadRequestDAO Unit & Integration Tests
 */

require_once __DIR__ . '/../../TestCase.php';

class DownloadRequestDAOTest extends TestCase {
    private ?int $deanId = null;
    private ?int $facultyId = null;
    private ?int $certId = null;

    public function setUp(): void {
        parent::setUp();
        $this->deanId = UserDAO::create([
            'username' => 'dr_dean_' . uniqid(),
            'password' => 'pass1234',
            'role' => 'admin',
            'full_name' => 'Dr. Test Dean',
            'email' => 'dean.dl@isufst.edu.ph',
            'department' => 'CICT'
        ]);
        $this->facultyId = UserDAO::create([
            'username' => 'dr_fac_' . uniqid(),
            'password' => 'pass1234',
            'role' => 'faculty',
            'full_name' => 'Prof. Test Faculty',
            'email' => 'fac.dl@isufst.edu.ph',
            'department' => 'CICT'
        ]);
        $this->certId = CertificateDAO::create([
            'user_id' => $this->facultyId,
            'title' => 'Test Faculty Record ' . uniqid(),
            'category' => 'Seminar',
            'issuer' => 'ISUFST',
            'date_issued' => '2026-12-01',
            'file_path' => 'dummy.enc',
            'file_type' => 'pdf',
            'file_hash' => hash('sha256', uniqid()),
            'file_size' => 1024
        ]);
    }

    public function tearDown(): void {
        $pdo = Database::getConnection();
        if ($this->certId) {
            $pdo->prepare("DELETE FROM download_requests WHERE certificate_id = ?")->execute([$this->certId]);
            $pdo->prepare("DELETE FROM certificates WHERE id = ?")->execute([$this->certId]);
        }
        if ($this->deanId) {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$this->deanId]);
        }
        if ($this->facultyId) {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$this->facultyId]);
        }
        parent::tearDown();
    }

    public function testRequestDenyAndApproveWorkflow(): void {
        $this->assertFalse(DownloadRequestDAO::isApproved($this->certId, $this->deanId));

        $reqId = DownloadRequestDAO::createRequest($this->certId, $this->deanId, $this->facultyId, 'Accreditation check');
        $this->assertTrue($reqId > 0);
        $this->assertFalse(DownloadRequestDAO::isApproved($this->certId, $this->deanId));
        $this->assertTrue(DownloadRequestDAO::countPendingForFaculty($this->facultyId) >= 1);

        // Wrong faculty cannot respond
        $this->assertFalse(DownloadRequestDAO::respond($reqId, $this->deanId, 'approved'));

        // Faculty denies
        $this->assertTrue(DownloadRequestDAO::respond($reqId, $this->facultyId, 'denied'));
        $this->assertFalse(DownloadRequestDAO::isApproved($this->certId, $this->deanId));

        // Dean can re-request after denial, then faculty approves
        $reqId2 = DownloadRequestDAO::createRequest($this->certId, $this->deanId, $this->facultyId);
        $this->assertTrue($reqId2 > $reqId);
        $this->assertTrue(DownloadRequestDAO::respond($reqId2, $this->facultyId, 'approved'));
        $this->assertTrue(DownloadRequestDAO::isApproved($this->certId, $this->deanId));
    }
}
