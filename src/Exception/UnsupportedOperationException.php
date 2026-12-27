<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Exception;

/**
 * The User API has no endpoint for this operation. Billing modules must surface this
 * as a failure (or as a manual task), never as a silent success.
 */
final class UnsupportedOperationException extends ResellerException
{
}
