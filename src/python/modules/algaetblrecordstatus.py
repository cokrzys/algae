"""

  algae framework | Record status and support for ref.record_status.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

"""

import sys

from algaedb import algaeDB
from algaetblbase import algaeTblBase

class algaeTblRecordStatus(algaeTblBase): # do NOT inherit from algaeTblNamedObjectBase to avoid endless loops
    
    ACTIVE = 'Active'
    INACTIVE = 'InActive'
    ACTIVE_AND_INACTIVE = '%Active%'

    def __init__(self):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        super().__init__()
        self.table_name = 'ref.record_status'
        self.name = None
        self.html_color = None
        self.sort_order = None
        self.description = None
        
    def read_row_from_database_with_name(self, db, name, deep_read = False):
    #------------------------------------------------------------------------------
        """
        Read a row from the database with a name.
        """
        sql = self.get_sql()
        sql += u""" WHERE {table}.name = %(name)s""".format(table=self.table_name)
        return self.read_row_from_database_with_sql(db, sql, {'name': name}, deep_read)
    
    
    def getFilter(type, column = 'record_status_rowid_fk'):
    #------------------------------------------------------------------------------
        """
        Get a record status filter.
        
        @param string type algaeTblRecordStatus::ACTIVE, algaeTblRecordStatus::INACTIVE, 
            algaeTblRecordStatus::ACTIVE_AND_INACTIVE.
        @param string column Column filter applies to, default record_status_rowid_fk.
        @return string Filter like " record_status_rowid_fk IN (SELECT rowid FROM ref.record_status WHERE name IN ('Active')) "
        """
        rs = algaeTblRecordStatus()
        return " " + column + " IN (SELECT rowid FROM " + rs.table_name + " WHERE name IN ('" + type + "')) "

    