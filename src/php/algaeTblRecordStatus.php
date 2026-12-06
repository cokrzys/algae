<?php

/**

  algae framework | Base class for ref.record_status table.
  
  Record status indicator orginally setup to indicate Active or InActive for data that is obsolete but cannot or should not be deleted. 
  Does NOT inherit from a named objects base table to avoid endless loops.

  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

*/

class algaeTblRecordStatus extends algaeTblBase
{
  
  public $name;
  public $html_color;
  public $sort_order;
  public $description;
  
  const ACTIVE = 'Active';
  const INACTIVE = 'InActive';
  const ACTIVE_AND_INACTIVE = '%Active%';
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
    parent::__construct();
    $this->init();
  }
  
  /**
   * Initial default values.
   */
  public function init()
  // --------------------------------------------------------------------------
  {
    parent::init();
    $this->table_name = 'ref.record_status';
    $this->name = 'Active';
    $this->html_color = '#000000';
    $this->sort_order = 1;
    $this->description = null;
  }
  
  public function getControl($calling_class, $fk_column_name = null)
  // --------------------------------------------------------------------------
  {
    return algaeForm::selectWithTableAndFieldWithRowid($this->table_name, 'name',
      $calling_class->get_control_id('record_status_rowid_fk'), $this->name, True);
  }
  
  /**
   * Write status and color code to a two column table.
   */
  public function writeAsTwoColumns()
  // --------------------------------------------------------------------------
  {
    algaeTable::writeTwoColumns('Status', algaeCore::getColorBlock($this->html_color, True, $this->name), False);
  }
  
  /**
   * Get a record status filter.
   * 
   * @param string $type algaeTblRecordStatus::ACTIVE, algaeTblRecordStatus::INACTIVE, 
   *                     algaeTblRecordStatus::ACTIVE_AND_INACTIVE.
   * @param string $column Column filter applies to, default record_status_rowid_fk.
   * @return string Filter like 
   * " record_status_rowid_fk IN (SELECT rowid FROM ref.record_status WHERE name IN ('Active')) "
   */
  public static function getFilter($type, $column = 'record_status_rowid_fk')
  // --------------------------------------------------------------------------
  {
    $rs = new algaeTblRecordStatus();
    return " $column IN (SELECT rowid FROM $rs->table_name WHERE name IN ('" . $type . "')) ";
  }
  
  /**
   */
  public function set_rowid_for_active()
  // --------------------------------------------------------------------------
  {
    $sql = $this->get_sql() . " WHERE $this->table_name.name = $1";
    $this->rowid = algaeDB::getScalarInteger($sql, array('Active'), null);
  }
  
}

