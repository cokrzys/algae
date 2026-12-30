<?php

/**
  Algae core.standard_query table support.
  
  @author    Brian Krzys (cokrzys@gmail.com)
  @copyright 2023 RTSpatial Ltd.
*/

class algaeTblCoreStandardQuery extends algaeTblNamedObjectBase
{
  
  CONST STANDARD_QUERY_TAG = 'standardQuery';
  
  public $sql;
  public $prototype;
  public $application;
  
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
    $this->table_name = 'core.standard_query';
    $this->editpage = 'edit_standard_query.php';
    $this->browsepage = 'browse_standard_queries.php';
    $this->deletepage = 'delete_standard_query.php';
    $this->homepage = 'standard_query.php';
    $this->itemName = 'Standard Query';
    $this->canCopy = True;
    $this->sql = null;
    $this->prototype = null;
    $this->application = null;
  }
  
  protected function getTableHeaderActionLinks($openInNewTab = False)
  // --------------------------------------------------------------------------
  {
    global $app;
    $html = '';
    $separator = '';
    if (strlen($this->editpage) > 0)
    {
      $html .= $separator . $app->getPageLink($this->editpage, 'Add a ' . $this->itemName, algaeAccess::ROLE_WRITE, $app->settings->appName, '', $openInNewTab);
      $separator = $app->settings->menuSeparator;
    }
    if (strlen($this->browsepage) > 0)
    {
      $html .= $separator . $app->getPageLink($this->browsepage, algaeCore::getSingularOrPlural(2, $this->itemName), algaeAccess::ROLE_WRITE, $app->settings->appName, '', $openInNewTab);
      $separator = $app->settings->menuSeparator;
    }
    return $html;
  }
  
  protected function addDerivedFieldsToOverallDetails()
  // --------------------------------------------------------------------------
  {
    algaeTable::writeTwoColumns('Prototype', $this->prototype);
    algaeTable::writeTwoColumns('Application', $this->application);
  }
  
  /**
   * Show form to edit a record.
   */
  public function showForm()
  // --------------------------------------------------------------------------
  {
    $f = new algaeForm();
    //
    // ----- get data if editing
    //
    if (isset($_REQUEST['rowid']))
    {
      $this->read_row_from_database_with_rowid($_REQUEST['rowid']);
    }
    algaeForm::startTabs(array(
      array('#overview_tab', 'Overview'),
      array('#sql_tab', 'SQL'),
      array('#existing_tab', 'Existing ' . algaeCore::getSingularOrPlural(2, $this->itemName))
    ));
    //
    // ----- start the form
    //
    echo '<div id="overview_tab">';
    $f->startForm(algaeForm::getDefaultToken($this));
    
    if (isset($_REQUEST['rowid']))
    {
      $this->read_row_from_database_with_rowid($_REQUEST['rowid']);
      if ( (isset($_REQUEST['copy'])) && ($_REQUEST['copy'] == 'True') )
      {
        $this->rowid = null;
        $this->name .= ' (copy)';
      }
    }
    
    if ($this->rowid > 0)
    {
      echo '<input type="hidden" name="rowid" value="', $this->rowid, '" />';
    }
    //
    // ----- table to keep items aligned
    //
    algaeTable::start('formTable', 'algae_form_table', '');
    algaeTable::writeHeader(array(), False);
    //
    // ----- name
    //
    algaeTable::writeTwoColumns('Name', algaeForm::inputText($this->get_control_id('name'),
      $this->name, 50, algaeForm::REQUIRED), False);
    //
    // ----- application
    //
    $sql = "SELECT DISTINCT(application) FROM $this->table_name ORDER BY 1";
    algaeTable::writeTwoColumns('Application', algaeForm::inputTextWithSelection($this->get_control_id('application'),
      $this->application, $sql, 50), False);
    //
    // ----- prototype
    //
    algaeTable::writeTwoColumns('Prototype', '', False);
    echo '<tr><td colspan="2">';
    echo '<textarea name="' . $this->get_control_id('prototype') . '" cols="83" rows="3">', algaeCore::toHtml($this->prototype), '</textarea><p />';
    echo '</td></tr>';
    //
    // ----- fields from a derived class
    //
    $this->addDerivedFieldsToForm();
    //
    // ----- description
    //
    algaeTable::writeTwoColumns('Description', '', False);
    echo '<tr><td colspan="2">';
    echo '<textarea name="' . $this->get_control_id('description') . '" cols="83" rows="6">', algaeCore::toHtml($this->description), '</textarea><p />';
    echo '</td></tr>';
    //
    // ----- record status
    //
    algaeTable::writeTwoColumns('Status', $this->record_status->getControl($this), False);
    algaeTable::end();
    $f->submitButton('Save', False);
    echo '</div>';
    //
    // ----- sql_tab
    //
    echo '<div id="sql_tab">';
    echo '<textarea name="sql" id="sql" cols="110" rows="18">', algaeCore::toHtml($this->sql), '</textarea><p />';
    algaeCore::addJavaScript("algaefw.makeTextareaSQL('sql', 525);");
    echo '</div>';
    //
    // ----- existing_tab
    //
    echo '<div id="existing_tab">';
    $this->showAddLink = False;
    $this->reportRecords();
    echo '</div>';
    //
    // ----- end tabs
    //
    algaeForm::endTabs('tabs');
    echo '</form>';
    echo '<p />';
    echo '<p /><br />';
  }
  
  /**
   * Report details for the record.
   * {@inheritDoc}
   * @see algaeTblBase::reportDetails()
   */
  protected function reportDetails()
  // --------------------------------------------------------------------------
  {
    algaeForm::startTabs(array(
      array('#summary_tab', $this->itemName),
      array('#sql_tab', 'SQL')
    ));
    //
    // ----- summary_tab
    //
    echo '<div id="summary_tab">';
    $this->reportOverallDetails();
    echo '</div>';
    //
    // ----- positions_tab
    //
    echo '<div id="sql_tab">';
    echo SqlFormatter::highlight($this->sql);
    echo '</div>';
    //
    // ----- end tabs
    //
    algaeForm::endTabs('tabs');
  }
  
  /**
   * Report a table of records.
   * {@inheritDoc}
   * @see algaeTblBase::reportRecords()
   */
  public function reportRecords($tableId = 'standardQueriesTable', $whereClause = '', $maxRecords = 10000)
  // --------------------------------------------------------------------------
  {
    global $app;
    $add_link = $app->getPageLink($this->editpage,
      'Add a ' . $this->itemName, algaeAccess::ROLE_WRITE, $app->config->app_name, '') . '<p />';
    $sql = $this->get_sql(True);
    $sql .= $whereClause;
    if ($this->showAddLink) { echo $add_link; }
    //
    // ----- run the query
    //
    $data = algaeDB::getArray($sql, array());
    if (count($data) > 0)
    {
      //
      // ----- initial the table
      //
      $tableId = $this->getDefaultRecordsTableId($tableId);
      algaeTable::initTablesorterJavascript($tableId, '[[1,0],[2,0]]');
      algaeTable::start($tableId, 'tablesorter', 'width:100%;');
      //
      // ----- table header
      //
      $header_array = array(
        array('Action', '15%'),
        array($this->itemName, '25%'),
        array('Application', '20%'),
        array('Description', '40%')
      );
      algaeTable::writeHeader($header_array, True);
      //
      // ----- loop through the results
      //
      $o = new algaeTblCoreStandardQuery();
      foreach ($data as $row)
      {
        $o->init();
        $o->showBrowsePageLink = False;
        $o->read_row_from_database_with_rowid($row[0]);
        echo '<tr>';
        algaeTable::writeData($o->getActionLinks(False, False), False);
        algaeTable::writeData($o->getHomepageLink(), False);
        algaeTable::writeData($o->application, False);
        algaeTable::writeData(algaeCore::getStringWithLinks($o->description), False);
        echo '</tr>';
      }
      algaeTable::end();
    }
  }
  
  /**
   * Test if string is JSON that references a standard query.
   * @param string $str Test if 
   */
  public static function isStandardQueryParameters($str)
  #------------------------------------------------------------------------------
  {
    $needle = '{"' . algaeTblCoreStandardQuery::STANDARD_QUERY_TAG . '"';
    $length = strlen($needle);
    return substr($str, 0, $length) === $needle;
  }
  
  /**
   * Get and complete any embedded standard queries.  These are standard queries
   * that are referenced from another standard query.
   * @return string|NULL The completed SQL with embedded standard queries included.
   */
  protected function getEmbeddedStandardQueries()
  // --------------------------------------------------------------------------
  {
    global $app;
    $sq_pos = strpos($this->sql, algaeTblCoreStandardQuery::STANDARD_QUERY_TAG);
    while ($sq_pos != FALSE)
    {
      $sq_end_pos = strpos($this->sql, '"}');
      
      if ($sq_end_pos > $sq_pos)
      {
        $parameters = substr($this->sql, $sq_pos - 2, $sq_end_pos - $sq_pos + 4);
        // echo 'DEBUG: parameters [', $parameters, ']<p />';
        
        $inner_sql = algaeTblCoreStandardQuery::getStandardQuery($parameters, False);
        
        $begin = substr($this->sql, 0, $sq_pos - 2);
        $end = substr($this->sql, $sq_end_pos + 2);
        // echo 'DEBUG: begin [', $begin, ']<p />';
        // echo 'DEBUG: inner_sql [', $inner_sql, ']<p />';
        // echo 'DEBUG: end [', $end, ']<p />';
        $this->sql = $begin . $inner_sql . $end;
        // echo 'DEBUG: sql [', $this->sql, ']<p />';
      }
      else 
      {
        $app->errorMessage('Missing </sq> tag in ' . $this->sql . '.');
      }
      
      $sq_pos = strpos($this->sql, algaeTblCoreStandardQuery::STANDARD_QUERY_TAG);
      // echo 'DEBUG: sq_pos [', $sq_pos, ']<p />';
      // $sq_pos = -1;
    }
    return $this->sql;
  }
  
  /**
   * Return a standard query for a given set of parameters.
   * @param string $parameters JSON parameters string.
   * @param boolean $substitute True to make substitutions on returned SQL.
   * @return NULL|mixed|string Standard SQL or null if problems.
   */
  public static function getStandardQuery($parameters, $substitute = True)
  // --------------------------------------------------------------------------
  {
    global $app;
    $ret_sql = null;
    $csq = new algaeTblCoreStandardQuery();
    
    $json_obj = json_decode($parameters, True);
    
    if (isset($json_obj['standardQuery']))
    {
      $csq->name = $json_obj['standardQuery'];
      $csq->read_row_from_database_with_name($csq->name);
      if ($csq->rowid > 0)
      {
        if (strpos($csq->sql, algaeTblCoreStandardQuery::STANDARD_QUERY_TAG) != FALSE)
        {
          // echo 'DEBUG: Found tag embedded in ', $csq->sql, '<p />';
          $ret_sql = $csq->getEmbeddedStandardQueries();
        }
        else 
        {
          $ret_sql = $csq->sql;
        }
        #
        #
        #
        if ( ($substitute) && (isset($json_obj['substitutionParameters'])) )
        {
          $subparms = $json_obj['substitutionParameters'];
          foreach ($subparms as $key => $val)
          {
            $ret_sql = str_replace($key, $val, $ret_sql);
          }
        }
      }
      else
      {
        $app->errorMessage('Standard Query ' . $csq->name . ' not found.');
      }
    }
    else
    {
      $app->errorMessage('standardQuery not found in parameters.');
    }
    return $ret_sql;
  }
  
  /**
   * Get SQL for a standard query using the name of the standard query.
   * Does not do any substitutions.
   * @param string $name Name of standard query.
   * @param string $replacements Array with keys of replacements to make.  For example: array('$name' => $name).
   * @return NULL|mixed|string Standard SQL or null if problems.
   */
  public static function getStandardQueryWithName($name, $replacements = array())
  // --------------------------------------------------------------------------
  {
    $parameters = '{"standardQuery":"' . $name . '"}';
    $sql = algaeTblCoreStandardQuery::getStandardQuery($parameters, False);
    if (strlen($sql) > 0)
    {
      foreach ($replacements as $search => $replacement)
      {
        $sql = str_replace($search, $replacement, $sql);
      }
    }
    return $sql;
  }
  
  /**
   * Get a "final" query which will be either the input query or a standard query pulled
   * from the parameters specified.
   * @param string $str SQL query or string of JSON parameters that can be used to read a standard query.
   * @return string SQL query.
   */
  public static function getFinalQuery($str)
  // --------------------------------------------------------------------------
  {
    if (algaeTblCoreStandardQuery::isStandardQueryParameters($str))
    {
      return algaeTblCoreStandardQuery::getStandardQuery($str);
    }
    return $str;
  }
  
  /**
   * Get a standard query via an AJAX call.
   */
  public static function ajaxGetStandardQuery()
  // --------------------------------------------------------------------------
  {
    $q = new algaeTblCoreStandardQuery();
    //
    // ----- check required parameters
    //
    if (isset($_POST['name']))
    {
      $q->read_row_from_database_with_name($_POST['name']);
      if ($q->rowid > 0)
      {
        $results = array();
        $results['status'] = 'success';
        $results['rowid'] = $q->rowid;
        $results['name'] = $q->name;
        $results['prototype'] = $q->prototype;
        $results['application'] = $q->application;
        $results['sql'] = $q->sql;
        echo json_encode($results, JSON_NUMERIC_CHECK);
        exit;
      }
    }
    echo json_encode(array('status'=>'fail'));
    exit;
  }
  
  /**
   * Get a select control to get standard queries for an application name.
   * @param string $application Application name, for example 'PlaceSet'.
   * @param string $id Control id.
   * @param string $default Default value.
   * @param boolean $required True/False if required, default False.
   * @param integer $width Width of control, automatic default which typically ends up too small.
   * @return string HTML select control.
   */
  public static function selectForApplication($application, $id, $default, $required=False, $width=null)
  // --------------------------------------------------------------------------
  {
    $o = new algaeTblCoreStandardQuery();
    if (is_numeric($default))
    {
      $o->read_row_from_database_with_rowid($default);
      $default = $o->name;
    }
    $sql = "SELECT name, rowid FROM $o->table_name WHERE application = '" . $application . "' ORDER BY 1";
    return algaeForm::selectWithSQL($sql, $id, $default, $required, [], $width);
  }
  
}


