<?php

/**

  algae framework | PostGIS map layer support.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

*/

class algaeMapLayerPostGIS extends algaeMapLayer
{	  	
	
	public $connection_file;
	public $sql;
	public $style;
	public $labelitem;
	
	/**
	 * Constructor with basic info.
	 */
	public function __construct($title, $wmsName, $zIndex, $srid_fk, $visible = True)
	// --------------------------------------------------------------------------
	{
	  parent::__construct($title, $wmsName, $zIndex, $srid_fk, $visible);
	}  	
	
  /**
	 * Initialize member variables to default values.
	 */
	public function init()
	// --------------------------------------------------------------------------
	{
	  parent::init();
	  $this->connection_file = null;
	  $this->sql = '';
	  $this->style = array();
	  $this->labelitem = null;
	}
	
	/**
	 * Get an array with the attributes of an object.  For example used to write to JSON
	 * with json_encode($a, JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT).
	 */
	public function getArray()
	// --------------------------------------------------------------------------
	{
	  $a = parent::getArray();
	  $a['connectionFile'] = $this->connection_file;
	  $a['sql'] = $this->sql;
	  return $a;
	} 	
	
	protected function addDataSource($mapFile)
	// --------------------------------------------------------------------------
	{
	  global $app;
	  
	  $connection_str = "host=" . $app->config->database_host;
	  $connection_str .= " port=" . $app->config->database_port;
	  $connection_str .= " dbname=" . $app->config->app_database;
	  $connection_str .= " user=" . $app->config->database_username;
	  $connection_str .= " password=" . $app->config->database_password;
	  
	  $this->writeLine($mapFile, 'CONNECTION "' . $connection_str . '"');
	  $this->writeLine($mapFile, 'CONNECTIONTYPE postgis');
	  
    // MapServer cannot handle geography so this converts to geometry and projects to 4326
    // the two USING clauses are required
    // DATA "geom FROM (SELECT rowid, name, ST_Transform(geog::geometry, 4326) AS geom FROM data.wine) AS data USING SRID=4326 USING UNIQUE rowid"
    
    $this->writeLine($mapFile, 'DATA "geom FROM (' . $this->sql . ') AS data USING SRID=4326 USING UNIQUE rowid"');
  	    
	}
	
	protected function addStyling($mapFile)
	// --------------------------------------------------------------------------
	{
	  $this->writeLine($mapFile, 'TYPE POINT');
	  if ($this->labelitem != null)
	  {
	    $this->writeLine($mapFile, 'LABELITEM "' . $this->labelitem . '"');
	  }
	  $this->writeLine($mapFile, 'CLASS');
	  $this->writeLine($mapFile, 'STYLE');
	  
	  if (count($this->style) == 0)
	  {
  	  $this->writeLine($mapFile, 'SYMBOL "circle"');
  	  $this->writeLine($mapFile, 'SIZE 3');
  	  # $this->writeLine($mapFile, 'COLOR 145 3 3 # dark red');
  	  $this->writeLine($mapFile, 'OUTLINECOLOR 0 0 0 # black');
  	  # $this->writeLine($mapFile, 'OUTLINECOLOR 25 25 25');
	  }
	  else 
	  {
	    foreach ($this->style as $line)
	    {
	      $this->writeLine($mapFile, $line);
	    }
	  }
	  
	  $this->writeLine($mapFile, 'END # style');
	  
	  if ($this->labelitem != null)
	  {
	    $this->writeLine($mapFile, 'LABEL');
	    $this->writeLine($mapFile, 'COLOR 0 0 0');
	    $this->writeLine($mapFile, 'OUTLINECOLOR 255 255 255');
	    $this->writeLine($mapFile, 'OUTLINEWIDTH 3');
	    # $this->writeLine($mapFile, 'SHADOWSIZE 3 3');
	    $this->writeLine($mapFile, 'TYPE TRUETYPE');
	    $this->writeLine($mapFile, 'FONT arial');
	    $this->writeLine($mapFile, 'SIZE 12');
	    # $this->writeLine($mapFile, 'ANTIALIAS TRUE');
	    $this->writeLine($mapFile, 'POSITION AUTO');
	    # $this->writeLine($mapFile, 'PARTIALS FALSE');
	    # $this->writeLine($mapFile, 'MINDISTANCE 300');
	    $this->writeLine($mapFile, 'FORCE TRUE');
	    $this->writeLine($mapFile, 'BUFFER 8');
	    $this->writeLine($mapFile, 'END # end of label');
	  }
	  
	  
	  $this->writeLine($mapFile, 'END # class');
	}
	
}

