<?php

namespace Lipscore\RatingsReviews\Plugin\Ui;

use Magento\Framework\Api\Filter;
use Magento\Framework\Data\Collection;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Select;
use Magento\Framework\View\Element\UiComponent\DataProvider\RegularFilter;

/**
 * Applies the order grid invitation status filter, including orders without an invitation.
 */
class OrderGridInvitationFilter
{
    /**
     * Filter by the status expression instead of the raw column.
     *
     * @param RegularFilter $subject
     * @param callable $proceed
     * @param Collection $collection
     * @param Filter $filter
     * @return void
     */
    public function aroundApply(RegularFilter $subject, callable $proceed, Collection $collection, Filter $filter)
    {
        if ($filter->getField() !== OrderGridInvitation::FIELD_STATUS
            || !$collection instanceof AbstractDb
            || !isset($collection->getSelect()->getPart(Select::FROM)[OrderGridInvitation::TABLE_ALIAS])
        ) {
            $proceed($collection, $filter);
            return;
        }

        $condition = $collection->getConnection()->prepareSqlCondition(
            OrderGridInvitation::STATUS_EXPRESSION,
            [$filter->getConditionType() ?: 'eq' => $filter->getValue()]
        );
        $collection->getSelect()->where($condition);
    }
}
