"""

  algae framework | 2D point class.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

"""

import math

class algaePoint2D():

    __radian = 0.0174532925199

    def __init__(self, x, y):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        self.x = x
        self.y = y

    @classmethod
    def from_point(cls, pt):
    #------------------------------------------------------------------------------
        return cls(pt.x, pt.y)

    def __repr__(self):
    #------------------------------------------------------------------------------
        """
        Handler for print(instance).
        """
        return "<%s x:%r y:%r>" % (self.__class__.__name__, self.x, self.y)

    def __eq__(self, other):
    #------------------------------------------------------------------------------
        """
        Test if points are exactly equal.
        """
        if self.x == other.x and self.y == other.y: return True
        return False

    def as_list(self):
    #------------------------------------------------------------------------------
        """
        Get point as a list of coordinates.
        """
        return [self.x, self.y]

    def dist(self, other):
    #------------------------------------------------------------------------------
        """
        Distance from point to another point.
        """
        dx = math.fabs(other.x - self.x)
        dy = math.fabs(other.y - self.y)
        return math.sqrt((dx*dx) + (dy*dy))

    def azimuth(self, other, normalize = False):
    #------------------------------------------------------------------------------
        """
        Calculate the azimuth from the point to another point.  Set normalize
        true to normalize from 0-180.
        """
        deltax = other.x - self.x
        deltay = other.y - self.y
        azim = 0.0
        #
        # ----- if points are equal return 0 azimuth
        #
        if self == other:
            return azim
        if deltay != 0.0:       # do not divide by 0
            azim = math.atan(deltax / deltay) / algaePoint2D.__radian
            if deltay < 0:
                azim += 180.0       # for south azimuths
            else:
                if deltax < 0:
                    azim += 360.0     # for nw azimuths
        else: # east or west azimuth
            if deltax > 0:
                azim = 90.0
            else:
                azim = 270.0
        if normalize and azim > 180.0:
            azim = azim - 180.0
        return azim

    def azimuth_move(self, azimuth, distance):
    #------------------------------------------------------------------------------
        """
        Move point a given distance along a given azimuth.
        """
        self.x += (distance * math.sin(azimuth * algaePoint2D.__radian))
        self.y += (distance * math.cos(azimuth * algaePoint2D.__radian))

    def rotate_about_origin(self, azimuth):
    # ------------------------------------------------------------------------------
        """
        Rotate the point about the origin, azimuth is specified in degrees
        clockwise from north.
        """
        theta = 90.0 - azimuth
        ptOrig = algaePoint2D(self.x, self.y)
        self.x = ptOrig.x * math.cos(math.radians(theta)) - ptOrig.y * math.sin(math.radians(theta))
        self.y = ptOrig.x * math.sin(math.radians(theta)) + ptOrig.y * math.cos(math.radians(theta))

    def shift(self, pt_shift):
    #------------------------------------------------------------------------------
        """
        Shift the point.
        """
        self.x += pt_shift.x
        self.y += pt_shift.y

