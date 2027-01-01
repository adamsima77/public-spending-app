<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\NoticeLotService;
use App\Services\NoticeService;
use App\Services\OrganizationService;
use App\Services\SettledContractService;
use App\Services\TenderService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExternalRouteIdentifierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('notices', function (Blueprint $table): void {
            $table->id();
            $table->string('notice_id');
            $table->unsignedSmallInteger('notice_version');
            $table->boolean('is_latest');
        });
        Schema::create('procedures', function (Blueprint $table): void {
            $table->id();
            $table->string('procedure_identifier')->nullable();
        });
        Schema::create('notice_lots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('procedure_id');
            $table->string('lot_reference');
        });
        Schema::create('lot_tenders', function (Blueprint $table): void {
            $table->id();
            $table->string('notice_id');
            $table->foreignId('notice_record_id');
            $table->string('tender_ref');
        });
        Schema::create('settled_contracts', function (Blueprint $table): void {
            $table->id();
            $table->string('notice_id');
            $table->foreignId('notice_record_id');
            $table->string('contract_ref');
        });
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('country')->nullable();
            $table->string('cin')->nullable();
            $table->string('tin')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('settled_contracts');
        Schema::dropIfExists('lot_tenders');
        Schema::dropIfExists('notice_lots');
        Schema::dropIfExists('procedures');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('organizations');

        parent::tearDown();
    }

    public function test_notice_route_identifier_selects_the_requested_version_and_keeps_legacy_ids(): void
    {
        DB::table('notices')->insert([
            ['notice_id' => 'N-123', 'notice_version' => 1, 'is_latest' => false],
            ['notice_id' => 'N-123', 'notice_version' => 2, 'is_latest' => true],
        ]);
        $notice = app(NoticeService::class)->resolveRouteIdentifier('N-123-1');

        self::assertSame(1, $notice->notice_version);
        self::assertSame($notice->id, app(NoticeService::class)->resolveRouteIdentifier('N-123~1')->id);
        self::assertSame($notice->id, app(NoticeService::class)->resolveRouteIdentifier((string) $notice->id)->id);
    }

    public function test_lot_route_identifier_scopes_repeated_lot_references_to_the_procedure(): void
    {
        $firstProcedure = DB::table('procedures')->insertGetId(['procedure_identifier' => 'PROC-1']);
        $secondProcedure = DB::table('procedures')->insertGetId(['procedure_identifier' => 'PROC-2']);
        DB::table('notice_lots')->insert([
            ['procedure_id' => $firstProcedure, 'lot_reference' => 'LOT-1'],
            ['procedure_id' => $secondProcedure, 'lot_reference' => 'LOT-1'],
        ]);
        $lot = app(NoticeLotService::class)->resolveRouteIdentifier('PROC-2-LOT-1');

        self::assertSame($secondProcedure, $lot->procedure_id);
    }

    public function test_tender_and_contract_route_identifiers_use_the_current_notice_version(): void
    {
        $oldNotice = DB::table('notices')->insertGetId([
            'notice_id' => 'N-123',
            'notice_version' => 1,
            'is_latest' => false,
        ]);
        $currentNotice = DB::table('notices')->insertGetId([
            'notice_id' => 'N-123',
            'notice_version' => 2,
            'is_latest' => true,
        ]);
        DB::table('lot_tenders')->insert([
            ['notice_id' => 'N-123', 'notice_record_id' => $oldNotice, 'tender_ref' => 'TEN-1'],
            ['notice_id' => 'N-123', 'notice_record_id' => $currentNotice, 'tender_ref' => 'TEN-1'],
        ]);
        DB::table('settled_contracts')->insert([
            ['notice_id' => 'N-123', 'notice_record_id' => $oldNotice, 'contract_ref' => 'CON-1'],
            ['notice_id' => 'N-123', 'notice_record_id' => $currentNotice, 'contract_ref' => 'CON-1'],
        ]);

        self::assertSame(
            $oldNotice,
            app(TenderService::class)->resolveRouteIdentifier('N-123-1-TEN-1')->notice_record_id,
        );
        self::assertSame(
            $currentNotice,
            app(TenderService::class)->resolveRouteIdentifier('N-123-2-TEN-1')->notice_record_id,
        );
        self::assertSame(
            $currentNotice,
            app(SettledContractService::class)->resolveRouteIdentifier('N-123-2-CON-1')->notice_record_id,
        );
    }

    public function test_organization_route_identifier_uses_country_scoped_business_identifiers(): void
    {
        DB::table('organizations')->insert([
            ['country' => 'SK', 'cin' => '12345678', 'tin' => null],
            ['country' => 'CZ', 'cin' => '12345678', 'tin' => null],
        ]);
        $organization = app(OrganizationService::class)->getByIdentifier('cin-SK-12345678');

        self::assertSame('SK', $organization->country);
    }
}
