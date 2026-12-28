<?php
/**
 * Thrown by icms_db_legacy_PdoDatabase::transaction() when its transaction wasn't committed, so its changes are undone.
 * Catch it to tell the person that what they did didn't happen.
 *
 * @category	ICMS
 * @package		icms_db
 */

class icms_db_TransactionException extends RuntimeException {
}
