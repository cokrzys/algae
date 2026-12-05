<?php

  /**
  
    algae framework | Edit a standard query.
    
    @author    Brian Krzys (brian.krzys@rtspatial.com)
    @copyright (c) 2026 RTSpatial Ltd.
    @license   SPDX-License-Identifier: MIT
    @link      https://github.com/cokrzys/algae
  
  */
  
  //
  // ----- initial the algae framework and application
  //
  require_once 'algaeApp.php';
  require_once 'classes/stocksApp.php';
  $app = new algaeApp();
  //
  // ----- check login and rights
  //
  algaeAccess::isLoggedIn();
  $app->readRoles();
  $app->isSufficientRights(algaeAccess::ROLE_READ, $app->config->app_name);
  //
  // ----- initial the html page
  //
  $title = 'Standard Query';
  $app->startPage($title);
  $app->showHeader($title);
  //
  // ----- page content
  //
  $sq = new algaeTblCoreStandardQuery();
  $sq->processForm();
  $sq->showForm();
  //
  // ----- finish up and close page
  //
  $app->showFooter();
  $app->closePage();