<?php

namespace Restruct\Silverstripe\GroupableGridfield\Tests;

use ReflectionClass;
use Restruct\Silverstripe\GroupableGridfield\GridFieldGroupable;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse_Exception;
use SilverStripe\Control\Session;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_Base;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;

/**
 * The 5.0 API cleanup (#10): what was kept on 2.x and 4.x for backward compatibility only is gone.
 *
 * - `GridFieldGroupable::$immediateUpdate`: immediate mode follows GridFieldOrderableRows alone,
 *   as the JavaScript does; the property could only make the two disagree again.
 * - Groups data submitted as top-level `{groupsField}[key][]` request vars (divider templates from
 *   before 2.4.0): only the grid-namespaced `{GridName}[{groupsField}][key][]` inputs count.
 */
class ApiCleanupTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [
        GroupableLegacySource::class,
        GroupableLegacyItem::class,
    ];

    /** @var GroupableTestController */
    protected $testController;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logInWithPermission('ADMIN');
    }

    protected function tearDown(): void
    {
        if ($this->testController) {
            $this->testController->popCurrent();
        }
        parent::tearDown();
    }

    /**
     * Push a controller whose request carries these POST vars: the request the pre-2.4 fallback
     * read the top-level groups from.
     */
    private function pushController(array $postVars = []): GroupableTestController
    {
        $request = new HTTPRequest($postVars ? 'POST' : 'GET', '/', [], $postVars);
        $request->setSession(new Session([]));
        $this->testController = GroupableTestController::create();
        $this->testController->setRequest($request);
        $this->testController->pushCurrent();

        return $this->testController;
    }

    private function createLegacySource(): GroupableLegacySource
    {
        $Source = GroupableLegacySource::create(['Title' => 'Map']);
        $Source->Sections = ['sec_a' => 'Alpha', 'sec_b' => 'Beta'];
        $Source->write();

        return $Source;
    }

    private function buildLegacyGrid(GroupableLegacySource $Source, ?bool $immediate): array
    {
        $config = GridFieldConfig_Base::create();
        # null = no GridFieldOrderableRows at all
        if ($immediate !== null) {
            $orderable = GridFieldOrderableRows::create('SortOrder');
            $orderable->setImmediateUpdate($immediate);
            $config->addComponent($orderable);
        }
        $groupable = GridFieldGroupable::create('Section', 'Sectie', 'Overig', null, 'Sections');
        $config->addComponent($groupable);

        $grid = GridField::create('Items', 'Items', $Source->Items(), $config);
        $form = Form::create($this->testController, 'TestForm', FieldList::create($grid), FieldList::create());
        $form->loadDataFrom($Source);

        return [$grid, $groupable];
    }

    # ---------------------------------------------------------------- $immediateUpdate

    public function testImmediateUpdateIsNoLongerAPublicProperty(): void
    {
        $class = new ReflectionClass(GridFieldGroupable::class);
        $this->assertFalse(
            $class->hasProperty('immediateUpdate') && $class->getProperty('immediateUpdate')->isPublic(),
            'GridFieldGroupable::$immediateUpdate is removed; configure GridFieldOrderableRows::setImmediateUpdate()'
        );
    }

    public function testImmediateUpdateFollowsOrderableRows(): void
    {
        $this->pushController();
        $Source = $this->createLegacySource();

        [$grid, $groupable] = $this->buildLegacyGrid($Source, false);
        $this->assertFalse($groupable->getImmediateUpdate($grid));

        [$grid, $groupable] = $this->buildLegacyGrid($Source, true);
        $this->assertTrue($groupable->getImmediateUpdate($grid));
    }

    public function testImmediateUpdateIsOnWithoutOrderableRows(): void
    {
        # The unsupported no-OrderableRows case keeps the former default of the removed property
        $this->pushController();
        [$grid, $groupable] = $this->buildLegacyGrid($this->createLegacySource(), null);
        $this->assertTrue($groupable->getImmediateUpdate($grid));
    }

    # ---------------------------------------------------------------- pre-2.4 top-level groups vars

    public function testSaveIgnoresTopLevelGroupsRequestVars(): void
    {
        $this->pushController([
            'Sections' => ['key' => ['sec_a', 'sec_z'], 'val' => ['Alpha', 'Injected']],
        ]);
        $Source = $this->createLegacySource();
        [$grid, $groupable] = $this->buildLegacyGrid($Source, true);
        # Nothing in the grid's own value: the old fallback would have read the request var
        $grid->setValue(null);

        $groupable->handleSave($grid, $Source);
        $Source->write();

        $this->assertSame(
            ['sec_a' => 'Alpha', 'sec_b' => 'Beta'],
            GroupableLegacySource::get()->byID($Source->ID)->dbObject('Sections')->getValue(),
            'Top-level {groupsField}[key][] request vars are no longer read'
        );
    }

    public function testBoundaryDragIgnoresTopLevelGroupsRequestVars(): void
    {
        $this->pushController();
        $Source = $this->createLegacySource();
        # Not immediate, so the handler returns the re-rendered grid rather than forwarding the
        # (absent) row order to GridFieldOrderableRows::handleReorder()
        [$grid, $groupable] = $this->buildLegacyGrid($Source, false);

        # A boundary drag (no item id) from a pre-2.4 divider template: the groups arrive as a
        # top-level request var, not inside the grid's own value
        $request = new HTTPRequest('POST', 'group_assignment', [], [
            'groupable_item_id' => '',
            'groupable_group_key' => '',
            'Sections' => ['key' => ['sec_a', 'sec_z'], 'val' => ['Alpha', 'Injected']],
        ]);
        $request->addHeader('X-SecurityID', $grid->getForm()->getSecurityToken()->getValue());

        try {
            $groupable->handleGroupAssignment($grid, $request);
        } catch (HTTPResponse_Exception $e) {
            # Whatever the handler answers, the point is what it wrote
        }

        $this->assertSame(
            ['sec_a' => 'Alpha', 'sec_b' => 'Beta'],
            GroupableLegacySource::get()->byID($Source->ID)->dbObject('Sections')->getValue(),
            'Top-level {groupsField}[key][] request vars are no longer read on a boundary drag'
        );
    }
}
