<?php

namespace Lipscore\RatingsReviews\Test\Unit\Plugin\Ui;

use Lipscore\RatingsReviews\Model\Logger;
use Lipscore\RatingsReviews\Model\ResourceModel\Invitation as InvitationResource;
use Lipscore\RatingsReviews\Plugin\Ui\OrderGridInvitation;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory;
use PHPUnit\Framework\TestCase;

class OrderGridInvitationTest extends TestCase
{
    /** @var array */
    private $map = [];

    /** @var array|null */
    private $join;

    /** @var array|null */
    private $derivedColumns;

    /**
     * @return void
     */
    public function testInvitationColumnsAreNotExposedUnderGridColumnNames()
    {
        $this->runPlugin();

        $this->assertSame(
            [
                OrderGridInvitation::JOIN_ORDER_ID => 'order_id',
                OrderGridInvitation::FIELD_STATUS => 'status',
                OrderGridInvitation::FIELD_DATE => 'updated_at',
            ],
            $this->derivedColumns
        );
        $this->assertArrayHasKey(OrderGridInvitation::TABLE_ALIAS, $this->join['name']);
        $this->assertInstanceOf(Select::class, $this->join['name'][OrderGridInvitation::TABLE_ALIAS]);
        $this->assertSame('lipscore_reminder.lipscore_order_id = main_table.entity_id', $this->join['cond']);
        $this->assertSame('lipscore_reminder.lipscore_invitation_date', $this->map[OrderGridInvitation::FIELD_DATE]);
        $this->assertSame(
            'IFNULL(lipscore_reminder.lipscore_invitation_status, 0)',
            $this->map[OrderGridInvitation::FIELD_STATUS]
        );
    }

    /**
     * @return void
     */
    public function testOtherGridsAreNotChanged()
    {
        $this->runPlugin('sales_invoice_grid_data_source');

        $this->assertSame([], $this->map);
        $this->assertNull($this->join);
    }

    /**
     * @param string $requestName
     * @return void
     */
    private function runPlugin($requestName = OrderGridInvitation::REQUEST_NAME)
    {
        $derived = $this->createStub(Select::class);
        $derived->method('from')->willReturnCallback(function ($table, $columns) use ($derived) {
            $this->assertSame('lipscore_invitation', $table);
            $this->derivedColumns = $columns;
            return $derived;
        });

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('isTableExists')->willReturn(true);
        $connection->method('select')->willReturn($derived);

        $select = $this->createStub(Select::class);
        $select->method('getPart')->willReturn(['main_table' => ['tableName' => 'sales_order_grid']]);
        $select->method('joinLeft')->willReturnCallback(function ($name, $cond, $cols) use ($select) {
            $this->join = ['name' => $name, 'cond' => $cond, 'cols' => $cols];
            return $select;
        });

        $collection = $this->createStub(AbstractDb::class);
        $collection->method('getConnection')->willReturn($connection);
        $collection->method('getSelect')->willReturn($select);
        $collection->method('addFilterToMap')->willReturnCallback(function ($filter, $alias) use ($collection) {
            $this->map[$filter] = (string) $alias;
            return $collection;
        });

        $resource = $this->createStub(InvitationResource::class);
        $resource->method('getMainTable')->willReturn('lipscore_invitation');

        $logger = $this->createMock(Logger::class);
        $logger->expects($this->never())->method('log');

        $plugin = new OrderGridInvitation($resource, $logger);
        $plugin->afterGetReport($this->createStub(CollectionFactory::class), $collection, $requestName);
    }
}
