<?php

/**

  algae framework | Configuration support.

  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae
 
*/

class algaeConfig
{
  
  const KEY_RTSPATIAL_LOCAL_CONFIG_PATH = 'RTSPATIAL_LOCAL_CONFIG_PATH';
  
  public $config_path;
  public $local_config_path;
  public $app_name;
  public $debug;
  
  public $admin_database;
  public $app_database;
  public $database_username;
  public $database_port;
  public $database_host;
  public $database_password;
  
  public $security_on;
  public $default_css;
  public $web_root_folder;
  public $favicon;
  public $session_username_key;
  public $login_page;
  public $default_page;
  public $download_page;
  public $tablesorter_theme;
  public $show_query_link;
  public $footer_message;
  public $menu_separator;
  public $app_folder;
  public $max_app_shortcuts;
  public $mapserver_error_file;
  public $mapserver_fontset_file;
  
  public $dex_json;   // data exchange configuration
  public $wm_json;    // web manifest, files to load
  public $apps_json;  // basic app configuration
  
  /**
   * Constructor.
   */
  public function __construct($load_detailed_config = True, $debug = False)
  // --------------------------------------------------------------------------
  {
    require_once 'algaeCore.php';
    
    $this->debug = $debug;
    $this->app_name = 'algae';
    $this->config_path = '/opt/algae-main/config/';
    $this->local_config_path = '/opt/rtspatial/config/';
    
    $this->admin_database = 'algae';
    $this->app_database = 'algae';
    $this->database_username = 'postgres';
    $this->database_port = 5432;
    $this->database_host = 'localhost';
    $this->database_password = 'take_a_chance';
    
    $this->security_on = False;
    $this->default_css = '/algae/css/algae.css';
    $this->web_protocol = 'http';
    $this->web_root_folder = '/var/www/html/';
    $this->favicon = '/algae/img/algae_favicon.png';
    $this->session_username_key = 'algae_username';
    
    $this->algae_root_url = '/algae';
    $this->login_page = '/algae/login.php';
    $this->logout_page = '/algae/logout.php';
    $this->default_page = '/algae/home.php';
    $this->download_page = '/algae/download_file.php';
    
    $this->algae_base_page = 'abp.php';
    $this->app_base_page = 'appbp.php';
    
    $this->tablesorter_theme = 'algae';
    $this->show_query_link = False;
    $this->footer_message = '&copy; 2020-' . date("Y") . ' <a href="https://www.rtspatial.com">RTSpatial Ltd</a>';
    $this->menu_separator = '&nbsp;|&nbsp;';
    
    $this->app_folder = 'algae';
    $this->max_app_shortcuts = 3;
    
    $this->session_maps_folder = '/var/www/html/algae/smaps/';
    $this->mapserver_error_file = '/var/www/html/algae/smaps/mapserver_errors.log';
    $this->mapserver_fontset_file = '/var/www/html/algae/mapserver/fonts.txt';
    
    // $this->postGISConnectionFile = '/usr/data/algae/connection.map';
    
    $this->process_status_page = 'process_status.php';
    
    $this->dex_json = array();
    $this->wm_json = array();
    $this->apps_json = array();
    
    //
    // ----- path for main configuration files
    //       config that a user should not edit
    //       updated with application updates
    //
    if ($debug) { echo 'OK: algaeConfig.php found at ', __DIR__, '<p />'; }
    $p = strpos(__DIR__, '/src/php');
    if ($p != false)
    {
      $this->config_path = substr(__DIR__, 0, $p) . DIRECTORY_SEPARATOR . 'config';
      if ($debug) { echo 'OK: config_path set to ', $this->config_path, '<p />'; }
    }
    else
    {
      echo 'ERROR: Unable to convert ', __DIR__, ' into the config path, defaulting to ', $this->config_path, '<p />';
    }
    //
    // ----- path for local configuration changes
    //       user config changes that override app settings
    //       never changed with app updates
    //
    if (getenv(algaeConfig::KEY_RTSPATIAL_LOCAL_CONFIG_PATH) !== false)
    {
      $this->local_config_path = getenv(algaeConfig::KEY_RTSPATIAL_LOCAL_CONFIG_PATH);
      if ($debug) { echo 'OK: local_config_path set to ', $this->local_config_path, '<p />'; }
    }
    else
    {
      if ($debug) { echo 'WARNING: Environment varible ', algaeConfig::KEY_RTSPATIAL_LOCAL_CONFIG_PATH, 
      ' not setup, defaulting to ', $this->local_config_path, '<p />'; }
    }
    //
    // ----- basic config for algae applications
    //       this is to support "boostrapping" an app so it can find it's include files
    //       do not add this to the loadConfigFiles() method
    //
    $this->loadJSONConfig(algaeCore::getFullPath($this->local_config_path, 'algae_apps.json'), $this->apps_json);
    //
    // ----- load detailed configuration files
    //
    if ($load_detailed_config)
    {
      $this->loadConfigFiles();
    }
  }
  
  public static function addAppIncludesPath($app_name)
  // --------------------------------------------------------------------------
  {
    $name_tag = 'name';
    $includes_tag = 'phpIncludesPath';
    $config = new algaeConfig(False, False);
    foreach ($config->apps_json as $app)
    {
      if ( (property_exists($app, $name_tag)) && ($app->{$name_tag} == $app_name) )
      {
        if (property_exists($app, $includes_tag))
        {
          set_include_path(get_include_path() . PATH_SEPARATOR . $app->{$includes_tag});
        }
        break;
      }
    }
  }
  
  /**
   * Files are typically loaded from a derived class as well so it's broken out here.
   */
  protected function loadConfigFiles()
  // --------------------------------------------------------------------------
  {
    $this->loadINIConfig(algaeCore::getFullPath($this->config_path, $this->app_name . '.ini'));
    $this->loadINIConfig(algaeCore::getFullPath($this->local_config_path, $this->app_name . '.ini'));
    $this->loadURLConfig();
    // $this->loadDataExchangeConfig();
    $this->loadJSONConfig(algaeCore::getFullPath($this->config_path, $this->app_name . '_dex.json'), $this->dex_json);
    $this->loadJSONConfig(algaeCore::getFullPath($this->config_path, $this->app_name . '_wm.json'), $this->wm_json);
  }
  
  protected function mergeINIConfig($config)
  // --------------------------------------------------------------------------
  {
    foreach ($config as $name => $val)
    {
      if (property_exists($this, $name))
      {
        $this->{$name} = $val;
      }
      else 
      {
        $this->{$name} = $val;
      }
    }
  }
  
  /**
   * Load configuration data from a file.
   * File is read from the path defined by the RTSPATIAL_CONFIG_PATH environment variable.
   * Filename = app_name.ini.
   * The configuratinon is read and stored in an associative array $this->config.
   * When data is read with the same key (i.e. APP_DATABASE) newer configurations replace older.
   */
  public function loadINIConfig($filename)
  // --------------------------------------------------------------------------
  {
    if (file_exists($filename) === true)
    {
      $ini_config = parse_ini_file($filename);
      $this->mergeINIConfig($ini_config);
      if ($this->debug) { echo 'OK: Loaded configuration file ', $filename, '<p />'; }
    }
    else 
    {
      if ($this->debug) { echo 'WARNING: Configuration file ', $filename, ' does not exist.<p />'; }
    }
  }
  
  /**
   */
  public function loadDataExchangeConfig()
  // --------------------------------------------------------------------------
  {
    $filename = $this->config_path . '/' . $this->app_name . '_dex.json';
    if ($this->debug) { echo 'DEBUG: Loading config file ', $filename, '<p /'; }
    if (file_exists($filename) === true)
    {
      $str = file_get_contents($filename);
      $json = json_decode($str);
      if ($this->debug) { echo 'OK: ', count($json), ' data exchange definition(s) read from ', $filename, '<p />'; }
      $this->dex_json = array_merge($this->dex_json, $json);
    }
    else
    {
      echo 'ERROR: Data exchange JSON file ', $filename, ' does not exist.<p />';
    }
  }
  
  /**
   */
  public function loadJSONConfig($filename, &$var)
  // --------------------------------------------------------------------------
  {
    if ($this->debug) { echo 'DEBUG: Starting JSON config load of ', $filename, '<p />'; }
    if (file_exists($filename) === true)
    {
      $str = file_get_contents($filename);
      $json = json_decode($str);
      if ($this->debug) { echo 'OK: ', count($json), ' JSON config items(s) read from ', $filename, '<p />'; }
      $var = array_merge($var, $json);
    }
    else
    {
      echo 'ERROR: JSON config file ', $filename, ' does not exist.<p />';
    }
  }
  
  public function loadURLConfig()
  // --------------------------------------------------------------------------
  {
    if (isset($_REQUEST['app_database']))
    {
      $this->app_database = algaeForm::cleanInput($_REQUEST['app_database']);
    }
  }
    
  public function getConfigAsArray()
  // --------------------------------------------------------------------------
  {
    $prop_array = array();
    $properties = get_object_vars($this);
    foreach ($properties as $name => $obj)
    {
      if ( (gettype($obj) == 'string') || (gettype($obj) == 'double') || (gettype($obj) == 'integer') || (gettype($obj) == 'boolean') )
      {
        if (strpos(strtoupper($name), 'PASS') != false)
        {
          $obj = '********';
        }
        $prop_array[$name] = $obj;
      }
    }
    ksort($prop_array);
    return $prop_array;
  }
  
  public function showConfig()
  // --------------------------------------------------------------------------
  {
    $properties = $this->getConfigAsArray();
    foreach ($properties as $key => $val)
    {
      echo $key, ' = ', strval($val), '<p />';
    }
  }
  
  public function getAppConfigParameter($app_name, $parameter_name)
  // --------------------------------------------------------------------------
  {
    $name_tag = 'name';
    foreach ($this->apps_json as $app)
    {
      if ( (property_exists($app, $name_tag)) && ($app->{$name_tag} == $app_name) )
      {
        if (property_exists($app, $parameter_name))
        {
          return $app->{$parameter_name};
        }
      }
    }
    echo 'ERROR: Unable to get configuration parameter ', $parameter_name, ' for app ', $app_name, '.<p />';
    return null;
  }
  
}




