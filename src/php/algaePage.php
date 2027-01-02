<?php

/**

  slate | Generic pages.
  
  Automates setup of common pages and eliminates the need for many individually coded pages. 
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

*/

class algaePage
{
  
  const HOMEPAGE = 'h';
  const EDITPAGE = 'e';
  const REPORTPAGE = 'r';
  const GRAPHPAGE = 'g';
  
  const CLASSTAG = 'c';
  const PAGETYPETAG = 'p';
  const ROWIDTAG = 'rowid';  # TODO: change when source pages are updated
  
  // const BASEPAGE = 'sp.php'; obsolete, replaced by config setting
  
  /**
   * Constructor.
   */
  public function __construct()
  // --------------------------------------------------------------------------
  {
  }
  
  public static function getPage($class, $type, $rowid = null)
  // --------------------------------------------------------------------------
  {
    global $app;
    $p = $app->config->app_base_page; 
    
    $class_name = null;
    if (gettype($class) == 'object')
    {
      $class_name = get_class($class);
    }
    else 
    {
      $class_name = $class;
    }
    $p .= '?' . algaePage::CLASSTAG . '=' . $class_name;
    $p .= '&' . algaePage::PAGETYPETAG . '=' . $type;
    if ($rowid != null)
    {
      $p .= '&' . algaePage::ROWIDTAG . '=' . $rowid;
    }
    return $p;
  }
  
  protected function checkRights($role)
  // --------------------------------------------------------------------------
  {
    global $app;
    //
    // ----- check login and rights
    //
    algaeAccess::isLoggedIn();
    $app->readRoles();
    $app->isSufficientRights($role, $app->config->app_name);
  }
  
  protected function start($title)
  // --------------------------------------------------------------------------
  {
    global $app;
    $app->startPage($title);
    $app->showHeader($title);
  }
  
  protected function end()
  // --------------------------------------------------------------------------
  {
    global $app;
    $app->showFooter();
    $app->closePage();
  }
  
  public function load()
  // --------------------------------------------------------------------------
  {
    //
    //
    //
    if ( (isset($_REQUEST[algaePage::CLASSTAG])) && (isset($_REQUEST[algaePage::PAGETYPETAG])) )
    {
      require_once $_REQUEST[algaePage::CLASSTAG] . '.php';
      if (class_exists($_REQUEST[algaePage::CLASSTAG]))
      {
        //
        // ----- check rights
        //       needs to be done before page object is created as constructor might need rights
        //       for example to read default parameters
        //
        $this->checkRights(algaeAccess::ROLE_READ);  // TODO: make variable
        //
        // ----- create object
        //
        $o = new $_REQUEST[algaePage::CLASSTAG]();
        if (isset($o))
        {
          $page_type = $_REQUEST[algaePage::PAGETYPETAG];
          //
          // ----- homepage
          //
          if ($page_type == algaePage::HOMEPAGE)
          {
            $this->start($o->itemName);
            $o->showHomepage();
            $this->end();
          }
          elseif ($page_type == algaePage::GRAPHPAGE)
          {
            $this->start($o->itemName);
            $o->showGraphAndData();
            $this->end();
          }
          else 
          {
            echo 'Unsupported page type.<p />';
          }
        }
      }
      else 
      {
        echo 'Object does not exist.<p />';
      }
    }
    else 
    {
      echo 'Missing required parameters.<p />';
    }
  }
  
}