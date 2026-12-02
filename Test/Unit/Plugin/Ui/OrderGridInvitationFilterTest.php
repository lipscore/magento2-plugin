<?php

namespace Lipscore\RatingsReviews\Test\Unit\Plugin\Ui;

use Lipscore\RatingsReviews\Plugin\Ui\OrderGridInvitation;
use Lipscore\RatingsReviews\Plugin\Ui\OrderGridInvitationFilter;
use Magento\Framework\Api\Filter;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\View\Element\UiComponent\DataProvider\RegularFilter;
use PHPUnit\Framework\TestCase;

class OrderGridInvitationFilterTest extends TestCase
{
    /** @var array */
    private $where = [];

    /** @var array|null */
    private $sqlCondition;

    /** @var bool */
    private $proceeded = false;

    /**
     * @return void
     */
    public function testStatusFilterUsesStatusExpression()
    {
        $this->apply(OrderGridInvitation::FIELD_STATUS, '0');

        $this->assertFalse($this->proceeded);
        $this->assertSame(
            ['IFNULL(lipscore_reminder.lipscore_invitation_status, 0)', ['eq' => '0']],
            $this->sqlCondition
        );
        $this->assertSame(['condition-sql'], $this->where);
    }

    /**
     * @return void
     */
    public function testOtherFieldsAreLeftToMagento()
    {
        $this->apply('created_at', '2026-12-01');

        $this->assertTrue($this->proceeded);
        $this->assertSame([], $this->where);
    }

    /**
     * @return void
     */
    public function testStatusFilterWithoutJoinIsLeftToMagento()
    {
        $this->apply(OrderGridInvitation::FIELD_STATUS, '0', false);

        $this->assertTrue($this->proceeded);
        $this->assertSame([], $this->where);
    }

    /**
     * @param string $field
     * @param string $value
     * @param bool $joined
     * @return void
     */
    private function apply($field, $value, $joined = true)
    {
        $from = ['main_table' => []];
        if ($joined) {
            $from[OrderGridInvitation::TABLE_ALIAS] = [];
        }

        $select = $this->createStub(Select::class);
        $select->method('getPart')->willReturn($from);
        $select->method('where')->willReturnCallback(function ($cond) use ($select) {
            $this->where[] = $cond;
            return $select;
        });

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('prepareSqlCondition')->willReturnCallback(function ($field, $condition) {
            $this->sqlCondition = [$field, $condition];
            return 'condition-sql';
        });

        $collection = $this->createStub(AbstractDb::class);
        $collection->method('getSelect')->willReturn($select);
        $collection->method('getConnection')->willReturn($connection);

        $filter = new Filter();
        $filter->setField($field)->setValue($value)->setConditionType('eq');

        $plugin = new OrderGridInvitationFilter();
        $plugin->aroundApply(
            $this->createStub(RegularFilter::class),
            function () {
                $this->proceeded = true;
            },
            $collection,
            $filter
        );
    }
}
