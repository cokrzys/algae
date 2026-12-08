"""

  algae framework | Standard query and support for core.standard_query.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

"""

import sys
import json

from algaedb import algaeDB
from algaetblnamedobjectbase import algaeTblNamedObjectBase

class algaeTblCoreStandardQuery(algaeTblNamedObjectBase):

    STANDARD_QUERY_TAG = 'standardQuery'
    
    def __init__(self):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        super().__init__()
        self.table_name = 'core.standard_query'
        self.sql = None
        self.application = None
        
    @staticmethod
    def is_standard_query_parameters(sql):
    #------------------------------------------------------------------------------
        """
        Test if string contains a reference to a standard query.
        """
        if sql != None:
            needle = '{"' + algaeTblCoreStandardQuery.STANDARD_QUERY_TAG + '"'
            return needle in sql
            # return sql.startswith('{"standardQuery"')
        return False

    def get_embedded_standard_queries(self, db):
    # ------------------------------------------------------------------------------
        """
        """
        sq_pos = self.sql.find(algaeTblCoreStandardQuery.STANDARD_QUERY_TAG)
        while sq_pos >= 0:
            sq_end_pos = self.sql.find('"}')
            if sq_end_pos > sq_pos:
                parameters = self.sql[sq_pos - 2 : sq_end_pos + 2]
                # print('DEBUG: parameters [' + parameters + ']')
                inner_sql = algaeTblCoreStandardQuery.get_standard_query(db, parameters, False)
                begin = self.sql[: sq_pos - 2]
                end = self.sql[sq_end_pos + 2:]
                # print('DEBUG: begin [' + begin + ']')
                # print('DEBUG: inner_sql [' + inner_sql + ']')
                # print('DEBUG: end [' + end + ']')
                self.sql = begin + inner_sql + end
            else:
                algaeApp.error_message('Missing standard query end tag in ' + self.sql)
            #
            #
            #
            sq_pos = self.sql.find(algaeTblCoreStandardQuery.STANDARD_QUERY_TAG)

        return self.sql
    
    @staticmethod
    def get_standard_query(db, parameters, substitute = True):
    #------------------------------------------------------------------------------
        """
        Example call:
        algaeTblCoreStandardQuery.get_standard_query(db, '{"standardQuery":"dailyQuotesToCheck"}')
        """
        ret_sql = None
        csq = algaeTblCoreStandardQuery()
        
        json_obj = json.loads(parameters)
        
        if 'standardQuery' in json_obj: 
            csq.name = json_obj['standardQuery']
            csq.read_row_from_database_with_name(db, csq.name)
            if csq.rowid != None:
                #
                # -----
                #
                if algaeTblCoreStandardQuery.STANDARD_QUERY_TAG in csq.sql:
                    ret_sql = csq.get_embedded_standard_queries(db)
                else:
                    ret_sql = csq.sql
                #
                # -----
                #
                if substitute and 'substitutionParameters' in json_obj:
                    subparms = json_obj['substitutionParameters']
                    for key, value in subparms.items():
                        ret_sql = ret_sql.replace(key, value)
            else:
                algaeApp.error_message('Standard Query %r not found.' % csq.name)
        else:
            algaeApp.error_message('standardQuery not found in %r.' % parameters)
            
        return ret_sql
    
    @staticmethod
    def get_final_query(db, str):
    #------------------------------------------------------------------------------
        """
        """
        if algaeTblCoreStandardQuery.is_standard_query_parameters(str):
            print('SQL contains standard query parameters.')
            return algaeTblCoreStandardQuery.get_standard_query(db, str)
        return str
    
        
    
    
    
    