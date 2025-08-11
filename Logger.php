<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Logger library for CodeIgniter.
 *
 * @package        Logger
 * @author         Parth Sutariya (https://github.com/pathusutariya)
 * @version        1.1.0
 * @license        GPL v3
 */
class Logger
{
  /**
   * Database connection
   *
   * @var BaseConnection
   */
  protected $db;

  /**
   * Table name used for logging
   *
   * @var string
   */
  protected $tableName = 'logger';

  /**
   * Mapping of class properties to table fields
   *
   * @var array<string,string>
   */
  protected $table_fields = [
    'id'         => 'id',
    'created_on' => 'created_on',
    'created_by' => 'created_by',
    'type'       => 'type',
    'type_id'    => 'type_id',
    'token'      => 'token',
    'comment'    => 'comment',
  ];

  protected $logid      = 0; // LogId to Retrieve
  protected $type       = false; // Type String
  protected $type_id    = false; // Type ID
  protected $token      = false; // Token
  protected $comment    = ''; // Comment adding
  protected $created_by = 0; // User ID
  protected $from_date; // From Date
  protected $to_date;   // To Date

  /**
   * Initialize database connection.
   *
   * @param BaseConnection|null $db Optional database connection for testing.
   */
  public function __construct(?BaseConnection $db = null)
  {
    $this->db = $db ?: \Config\Database::connect();
  }

  /**
   * Set UserID
   * @param int $userid
   * @return $this
   */
  public function user($userid) {
    $this->created_by = $userid;
    return $this;
  }

  /**
   * Set TypeID
   * @param string $type
   * @return $this
   */
  public function type($type) {
    $this->type = $type;
    return $this;
  }

  /**
   * Set  TypeID
   * @param int $id
   * @return $this
   */
  public function id($type_id) {
    $this->type_id = $type_id;
    return $this;
  }

  /**
   * Set Token
   * @param String $token
   * @return $this
   */
  public function token($token) {
    $this->token = $token;
    return $this;
  }

  /**
   * Set Comment
   * @param string $comment
   * @return $this
   */
  public function comment($comment) {
    $this->comment = $comment;
    return $this;
  }

  /**
   * 
   * @param type $from
   * @param type $to
   * @return $this
   */
  public function date_range($from, $to) {
    $this->from_date = $from;
    $this->to_date   = $to;
    return $this;
  }

  /**
   * Add Log, as Database Entry
   * @param void
   * @return void
   */
  public function log() {
    $data = [
      $this->table_fields['created_by'] => $this->created_by,
      $this->table_fields['type']       => $this->type,
      $this->table_fields['type_id']    => $this->type_id,
      $this->table_fields['token']      => $this->token,
      $this->table_fields['comment']    => $this->comment,
    ];
    $this->db->table($this->tableName)->insert($data);
    $this->logid = $this->db->insertID();
    $this->flush_parameter();
  }

  /**
   * Get last Log
   * @return array
   */
  public function last_log() {
    return $this->db->table($this->tableName)
      ->where('id', $this->logid)
      ->get()
      ->getRow();
  }

  /**
   * Apply query filters to the given builder.
   *
   * @param \CodeIgniter\Database\BaseBuilder $builder
   * @return \CodeIgniter\Database\BaseBuilder
   */
  protected function applyFilters($builder) {
    if ($this->created_by)
      $builder->where($this->table_fields['created_by'], $this->created_by);
    if ($this->type)
      $builder->where($this->table_fields['type'], $this->type);
    if ($this->type_id)
      $builder->where($this->table_fields['type_id'], $this->type_id);
    if ($this->token)
      $builder->where($this->table_fields['token'], $this->token);
    if ($this->logid)
      $builder->where($this->table_fields['id'], $this->logid);
    if ($this->from_date)
      $builder->where("{$this->table_fields['timestamp']} >", $this->from_date);
    if ($this->to_date)
      $builder->where("{$this->table_fields['created_at']} <=", $this->to_date);
    return $builder;
  }

  public function get_num() {
    $builder = $this->applyFilters($this->db->table($this->tableName));
    return $builder->countAllResults();
  }

  public function get() {
    $builder = $this->applyFilters($this->db->table($this->tableName));
    $result  = $builder->get();
    return $this->_dbcleanresult($result);
  }

  public function remove_log() {
    $builder = $this->applyFilters($this->db->table($this->tableName));
    $builder->delete();
  }

  public function get_ids() {
    $builder = $this->applyFilters(
      $this->db->table($this->tableName)->select('type_id')
    );
    $ids = $builder->get()->getResultArray();
    return array_column($ids, 'type_id');
  }

  protected function _dbcleanresult($result) {
    $rows  = $result->getResult();
    $count = count($rows);
    if ($count > 1)
      return $rows;
    if ($count === 1)
      return $rows[0];
    else
      return false;
  }

  /**
   * Reset Parameter
   */
  public function flush_parameter() {
    $this->comment = '';
    $this->token   = 0;
    $this->type    = 0;
    $this->type_id = 0;
  }

}
