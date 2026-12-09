"""

  algae framework | 2D box.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

"""

import math
from algaepoint2d import algaePoint2D

class algaeBox2D():

    def __init__(self, min_x, min_y, max_x, max_y):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        self.min_x = min(min_x, max_x)
        self.min_y = min(min_y, max_y)
        self.max_x = max(max_x, min_x)
        self.max_y = max(max_y, min_y)

    def overlaps(self, other):
    #------------------------------------------------------------------------------
        """
        Determine if one box overlaps another, does not calculate overlap, just returns True or False.
        """
        if self.max_x < other.min_x: return False
        if self.min_x > other.max_x: return False
        if self.min_y > other.max_y: return False
        if self.max_y < other.min_y: return False







