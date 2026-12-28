<?php

global $icmsConfig;
if(is_array($icmsConfig) AND isset($icmsConfig['language']) AND file_exists(XOOPS_ROOT_PATH.'/language/'.$icmsConfig['language'].'/core.php')) {
    require_once XOOPS_ROOT_PATH.'/language/'.$icmsConfig['language'].'/core.php';
} elseif(file_exists(XOOPS_ROOT_PATH.'/language/english/core.php')) {
    require_once XOOPS_ROOT_PATH.'/language/english/core.php';
}

class icms_db_legacy_PdoDatabase extends icms_db_legacy_Database {
	/**
	 * The PDO connection that performs operations behind the scenes
	 * @var icms_db_IConnection
	 */
	protected $pdo;
	/**
	 * Row count of the most recent statement
	 * @var int
	 */
	protected $rowCount = 0;
	/**
	 * How many transactions are open, counting the ones inside others
	 * @var int
	 */
	private $transactionDepth = 0;
	/**
	 * Whether a transaction inside another rolled back, so the outer one must too
	 * @var bool
	 */
	private $transactionRollbackOnly = false;

	public function __construct( $connection, $allowWebChanges = false ) {
		parent::__construct($connection, $allowWebChanges);
		$this->pdo = $connection;
        if($res = $this->query('SELECT @@character_set_database, @@collation_database')) {
            $collation = $this->fetchRow($res);
            if(strstr($collation[0], 'utf8mb4') AND strstr($collation[1], 'utf8mb4')) {
                $this->queryF('SET NAMES utf8mb4');
            }
        }
        $getModes = 'SELECT @@SESSION.sql_mode';
        $modesSet = false;
        if($res = $this->query($getModes)) {
            $modes = $this->fetchRow($res);
            $modes = $modes[0]; // only one result
            $modesSet = true;
            if(strstr($modes, 'STRICT_')) {
                $modes = explode(',', str_replace(array('STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES'), '', $modes)); // remove strict options
                $modes = array_filter($modes); // remove blanks, possibly caused by commas after removed modes
                $setModes = "SET SESSION sql_mode = '".implode(',',$modes)."'";
                if(!$res = $this->queryF($setModes)) {
                    $modesSet = false;
                }
            }
        }
        if(!$modesSet) {
            exit('Error: the database mode could not be set for proper operation of Formulize. Please notify a webmaster immediately. Thank you.');
        }
	}
	public function connect($selectdb = true) {
		return true;
	}

	/**
	 * Start a transaction. Other requests see the changes made in it all at once when it's committed,
	 * and never part way through. Only InnoDB tables take part: a change to a MyISAM table is made
	 * straight away, as it would be without a transaction. Don't change a table's structure inside one,
	 * because MySQL commits the transaction first.
	 *
	 * Always follow it with exactly one commit() or rollBack(), including before throwing. Transactions
	 * can be nested: only the outermost one is real, and the inner ones' commits and roll backs are
	 * counted against it, so a function that uses one can be called by another that does. If the database
	 * can't start one, the queries are made one at a time, as they would be without it.
	 *
	 * @return bool True if a transaction is open
	 */
	public function beginTransaction() {
		$this->transactionDepth++;
		if ($this->transactionDepth > 1) {
			return $this->pdo->inTransaction();
		}
		$this->transactionRollbackOnly = false;
		try {
			return $this->pdo->inTransaction() || $this->pdo->beginTransaction();
		} catch (Exception $e) {
			return false;
		}
	}

	/**
	 * Finish a transaction that beginTransaction() started. Inside another transaction this only counts
	 * it as finished, and the outer one decides. If something inside the transaction rolled back, the
	 * changes are undone instead of committed.
	 *
	 * @return bool True if the changes were committed, or will be with the outer transaction
	 */
	public function commit() {
		if ($this->transactionDepth < 1) {
			return false;
		}
		$this->transactionDepth--;
		if ($this->transactionDepth > 0) {
			return !$this->transactionRollbackOnly;
		}
		if ($this->transactionRollbackOnly) {
			$this->transactionRollbackOnly = false;
			$this->rollBackNow();
			return false;
		}
		try {
			// if none could be started, each query was committed as it was made
			return $this->pdo->inTransaction() ? $this->pdo->commit() : true;
		} catch (Exception $e) {
			return false;
		}
	}

	/**
	 * Undo the changes made since beginTransaction(), in InnoDB tables. Inside another transaction, the
	 * outer one is undone too when it finishes, since its changes may depend on these.
	 *
	 * @return bool True on success
	 */
	public function rollBack() {
		if ($this->transactionDepth < 1) {
			return false;
		}
		$this->transactionDepth--;
		if ($this->transactionDepth > 0) {
			$this->transactionRollbackOnly = true;
			return true;
		}
		$this->transactionRollbackOnly = false;
		return $this->rollBackNow();
	}

	private function rollBackNow() {
		try {
			return $this->pdo->inTransaction() ? $this->pdo->rollBack() : false;
		} catch (Exception $e) {
			return false;
		}
	}

	/**
	 * Make a change in a transaction, so other requests see things as they were before it, or as they are after it,
	 * and never part way. Begins the transaction, runs $work, and commits, or rolls back if $work throws, so every
	 * way out ends the transaction. Transactions inside $work, through this or beginTransaction(), count as part of
	 * this one, and if one of them rolls back, so does this.
	 *
	 *   $xoopsDB->transaction(function () use ($menuItems) {
	 *       ... every step of the change ...
	 *   });
	 *
	 * @param callable $work Makes the change. Throw to undo it.
	 * @return mixed What $work returns
	 * @throws icms_db_TransactionException if the transaction wasn't committed, because something inside it rolled back,
	 *   or the database refused. Its changes are undone, by this transaction or, inside another, by that one when the
	 *   exception reaches it. Whatever $work throws is thrown again, after rolling back.
	 */
	public function transaction(callable $work) {
		$this->beginTransaction();
		try {
			$result = $work();
		} catch (Throwable $e) {
			$this->rollBack();
			throw $e;
		}
		if (!$this->commit()) {
			$error = $this->error();
			throw new icms_db_TransactionException('The transaction was not committed, because something inside it was rolled back, or the database refused to commit it. Its changes are undone.' . ($error ? ' ' . $error : ''));
		}
		return $result;
	}
	public function close() {
 		$this->pdo = null;
  		return true;
	}
	public function quoteString($string) {
		return $this->pdo->quote($string);
	}
	public function quote($string) {
		return $this->pdo->quote($string);
	}
	public function escape($string) {
		return $this->pdo->escape($string);
	}
	public function error() {
		$error = $this->pdo->errorInfo();
		return $error[2];
	}
	public function errno() {
		$error = $this->pdo->errorInfo();
		return $error[1];
	}
	public function genId($sequence) {
		return 0; // will use auto_increment
	}

	public function query($sql, $limit = 0, $start = 0) {
		if (!$this->allowWebChanges && strtolower(substr(trim($sql), 0, 6)) != 'select')  {
			$bt = debug_backtrace();
			// get the calling file and function and line number
			$caller = array_shift($bt);
			$callerFile = $caller['file'];
			$callerLine = $caller['line'];
			trigger_error(_CORE_DB_NOTALLOWEDINGET. " (attempted from line $callerLine in $callerFile). Thrown by the query method ", E_USER_WARNING);
			return false;
		}
		return $this->queryF($sql, $limit, $start);
	}
	public function queryF($sql, $limit = 0, $start = 0) {
        $result = false;
		if (!empty ($limit)) {
			$start = !empty($start) ? (int)$start . ',' : '';
			$sql .= ' LIMIT ' . $start . (int)$limit;
		}
		try {
			$result = $this->pdo->query($sql);
            $this->rowCount = $result ? $result->rowCount() : false;
		} catch (Exception $e) {
		}
		return $result;
	}
	public function getInsertId() {
		return $this->pdo->lastInsertId();
	}
	public function getAffectedRows() {
		return $this->rowCount;
	}
	public function getFieldName($result, $offset) {
		if ($result) {
            $column = $result->getColumnMeta($offset);
            return $column['name'];
		} else {
			return false;
        }
	}
	public function getFieldType($result, $offset) {
		if ($result) {
            $column = $result->getColumnMeta($offset);
            return $column['mysql:decl_type'];
		} else {
			return false;
        }
	}
	public function getFieldsNum($result) {
		return $result ? $result->columnCount() : false;
	}
	public function fetchRow($result) {
		return $result ? $result->fetch( PDO::FETCH_NUM ) : false;
	}
	public function fetchArray($result) {
		return $result ? $result->fetch( PDO::FETCH_ASSOC ) : false;
	}
	public function fetchBoth($result) {
		return $result ? $result->fetch( PDO::FETCH_BOTH ) : false;
	}
	public function fetchColumn($result, $column) { // return array of all the values in this column (referenced by position in result, 0-based index)
		return $result ? $result->fetchAll( PDO::FETCH_COLUMN, intval($column) ) : false;
	}
	public function getRowsNum($result) {
		return $result ? $result->rowCount() : false;
	}
	public function freeRecordSet($result) {
		if ($result) {
            $result->closeCursor();
			return false;
		} else {
			return true;
		}
	}

    public function queryFromFile($file) {
        if (false !== ($fp = fopen($file, 'r'))) {
			$sql_queries = trim(fread($fp, filesize($file)));
            $pieces = array();
			icms_db_legacy_mysql_Utility::splitMySqlFile($pieces, $sql_queries);
			foreach ($pieces as $query) {
				// [0] contains the prefixed query
				// [4] contains unprefixed table name
				$prefixed_query = $sqlutil->prefixQuery(trim($query), $this->prefix());
				if ($prefixed_query != false) {
					$this->query($prefixed_query[0]);
				}
			}
			return true;
		}
		return false;
    }


}

