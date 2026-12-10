"""

  algae framework | 2D linestring.
  
  @author    Brian Krzys (brian.krzys@rtspatial.com)
  @copyright (c) 2026 RTSpatial Ltd.
  @license   SPDX-License-Identifier: MIT
  @link      https://github.com/cokrzys/algae

"""

import math
import logging
from algaepoint2d import algaePoint2D
from algaebox2d import algaeBox2D

class algaeLineString2D():

    log = logging.getLogger('main.log')

    def __init__(self):
    #------------------------------------------------------------------------------
        """
        Constructor.
        """
        self.point_list = []
        self.extents = None
        self.attribute_id = None

    def copy(self):
    #------------------------------------------------------------------------------
        """
        Copy to another linestring.
        """
        new_ls = algaeLineString2D()
        if self.get_num_points() > 0:
            for pt in self.point_list:
                new_ls.point_list.append(pt2d.Pt2d(pt.x, pt.y))
        new_ls.attribute_id = self.attribute_id
        return new_ls

    def get_num_points(self):
    #------------------------------------------------------------------------------
        """
        Get the number of points in the linestring.
        """
        if self.point_list == None: return 0
        return len(self.point_list)

    def calc_extents(self):
    #------------------------------------------------------------------------------
        null_value = 1.0e30
        min_x = null_value
        max_x = -null_value
        min_y = null_value
        max_y = -null_value
        for pt in self.point_list:
            min_x = min(min_x, pt.x)
            min_y = min(min_y, pt.y)
            max_x = max(max_x, pt.x)
            max_y = max(max_y, pt.y)
        if min_x != null_value and min_y != null_value:
            self.extents = algaeBox2D(min_x, min_y, max_x, max_y)
        else:
            algaeLineString2D.log.warning('Problem calculating the extents for a linestring with %r nodes.' %
                                     len(self.point_list))

    def length(self):
    #------------------------------------------------------------------------------
        """
        Get the length of the linestring, recalculates each time.
        """
        if self.point_list == None or len(self.point_list) <= 1: return 0.0
        length = 0.0
        for i in range(0, len(self.point_list) - 1):
            length += self.point_list[i].dist(self.point_list[i+1])
        return length

    def azimuth(self, normalize = False):
    #------------------------------------------------------------------------------
        """
        Get the azimuth of the linestring, recalculates each time.  Set normalize
        true to normalize from 0-180.
        """
        if self.point_list == None or len(self.point_list) <= 1: return None
        azimuth = None
        azimuth_sum = 0.0
        length = 0.0
        for i in range(0, len(self.point_list) - 1):
            segment_len = self.point_list[i].dist(self.point_list[i+1])
            length += segment_len
            azimuth_sum += ((self.point_list[i].azimuth(self.point_list[i+1]) + 360.0) * segment_len)
        if length > 0:
            azimuth = (azimuth_sum / length) - 360.0
            if normalize and azimuth > 180.0:
                azimuth = azimuth - 180.0
        return azimuth
    
    def azimuth_p1_pn(self, normalize = False):
    #------------------------------------------------------------------------------
        """
        Get the azimuth from the first point in a linestring to the last.
        Set normalize true to normalize from 0-180.
        """
        if self.point_list == None or len(self.point_list) <= 1: return None
        azimuth = self.point_list[0].azimuth(self.point_list[-1])
        if normalize and azimuth > 180.0:
            azimuth = azimuth - 180.0
        return azimuth

    def sinuosity(self):
    #------------------------------------------------------------------------------
        """
        Get the sinuosity of the line, defined as:
        sinuosity = total length of the line / straight line distance between the two endpoints
        """
        sinuosity = None
        length = self.length()
        if length > 0:
            straight_length = self.point_list[0].dist(self.point_list[-1])
            if straight_length > 0:
                # algaeLineString2D.log.info('Length %r Straight line length %r.' % (length, straight_length))
                return length / straight_length
        return sinuosity

    def straight_length(self):
    #------------------------------------------------------------------------------
        """
        Get the straight length of the line, defined as:
        straight line = distance between the two endpoints
        """

        straight_length = None
        length = self.length()
        if length > 0: straight_length = self.point_list[0].dist(self.point_list[-1])
        return straight_length

    def fractal_dimension(self):
    #------------------------------------------------------------------------------
        """
        Fractal Dimension (fd) = log(n) / (log(n) + log(d/l))
        n = the number of line segments that make up the line
        d = distance between the start and end points of the line
        l = total length of the line, i.e. cumulative length of all segments
        ref: http://www.spatialecology.com/htools/linemetrics.php
        """
        fd = None
        n = float(self.get_num_points() - 1)
        l = self.length()
        if n > 0 and l > 0:
            d = self.point_list[0].dist(self.point_list[-1])
            if d > 0:
                divisor = (math.log(n) + math.log(d/l))
                if divisor > 0:
                    fd = math.log(n) / divisor
        return fd

    def get_simple_list(self):
    #------------------------------------------------------------------------------
        """
        Get the linestring as a simple list of points.
        """
        if self.point_list == None: return None
        l = []
        for pt in self.point_list:
            l.append(pt.get_simple_list())
        return l

    def append(self, pt):
    #------------------------------------------------------------------------------
        """
        Add a point to the list.
        """
        self.point_list.append(pt)

    def same_direction(self, azm1, azm2, azimuth_tolerance):
    #------------------------------------------------------------------------------
        """
        """
        a1 = azm1 + 720.0
        a2 = azm2 + 720.0
        if a2 >= a1 - azimuth_tolerance and a2 <= a1 + azimuth_tolerance:
            return True
        return False

    def join(self, other, azimuth_tolerance = 30.0):
    #------------------------------------------------------------------------------
        """
        Join lines that are connected and directionally going in a similar
        direction defined by the tolerance angle.
        """
        if self.point_list[0] == other.point_list[0]:
            algaeLineString2D.log.debug('Touching case 1 two lines join at %r.' % self.point_list[0])
            azm1 = self.point_list[1].azimuth(self.point_list[0], False)
            azm2 = other.point_list[0].azimuth(other.point_list[1], False)
            algaeLineString2D.log.debug('  Azimuth 1 and 2: %r %r.' % (azm1, azm2))
            # if math.fabs(azm1 - azm2) <= azimuth_tolerance:
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = other.point_list[::-1] + self.point_list[1:]
                return True, 1
        if self.point_list[0] == other.point_list[-1]:
            algaeLineString2D.log.debug('Touching case 2 two lines join at %r.' % self.point_list[0])
            azm1 = self.point_list[0].azimuth(self.point_list[1], False)
            azm2 = other.point_list[-2].azimuth(other.point_list[-1], False)
            algaeLineString2D.log.debug('  Azimuth 1 and 2: %r %r.' % (azm1, azm2))
            # if math.fabs(azm1 - azm2) <= azimuth_tolerance:
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = other.point_list + self.point_list[1:]
                return True, 2
        if self.point_list[-1] == other.point_list[0]:
            algaeLineString2D.log.debug('Touching case 3 two lines join at %r.' % self.point_list[-1])
            azm1 = self.point_list[-2].azimuth(self.point_list[-1], False)
            azm2 = other.point_list[0].azimuth(other.point_list[1], False)
            algaeLineString2D.log.debug('  Azimuth 1 and 2: %r %r.' % (azm1, azm2))
            # if math.fabs(azm1 - azm2) <= azimuth_tolerance:
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = self.point_list + other.point_list[1:]
                return True, 3
        if self.point_list[-1] == other.point_list[-1]:
            algaeLineString2D.log.debug('Touching case 4 two lines join at %r.' % self.point_list[-1])
            azm1 = self.point_list[-2].azimuth(self.point_list[-1], False)
            azm2 = other.point_list[-1].azimuth(other.point_list[-2], False)
            algaeLineString2D.log.debug('  Azimuth 1 and 2: %r %r.' % (azm1, azm2))
            # if math.fabs(azm1 - azm2) <= azimuth_tolerance:
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = self.point_list + other.point_list[::-1][1:]
                return True, 4
        return False, 0

    def join_almost_touching(self, other, distance_tolerance = 10.0, azimuth_tolerance = 30.0):
    #------------------------------------------------------------------------------
        """
        Join lines that are almost touching and directionally going in a similar
        direction defined by the tolerance angle.
        """
        if self.point_list[0].dist(other.point_list[0]) <= distance_tolerance:
            algaeLineString2D.log.debug('Almost touching case 1 two lines join at %r.' % self.point_list[0])
            azm1 = self.point_list[1].azimuth(self.point_list[0], False)
            azm2 = other.point_list[0].azimuth(other.point_list[1], False)
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = other.point_list[::-1] + self.point_list
                return True, 1
        if self.point_list[0].dist(other.point_list[-1]) <= distance_tolerance:
            algaeLineString2D.log.debug('Almost touching case 2 two lines join at %r.' % self.point_list[0])
            azm1 = self.point_list[0].azimuth(self.point_list[1], False)
            azm2 = other.point_list[-2].azimuth(other.point_list[-1], False)
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = other.point_list + self.point_list
                return True, 2
        if self.point_list[-1].dist(other.point_list[0]) <= distance_tolerance:
            algaeLineString2D.log.debug('Almost touching case 3 two lines join at %r.' % self.point_list[-1])
            azm1 = self.point_list[-2].azimuth(self.point_list[-1], False)
            azm2 = other.point_list[0].azimuth(other.point_list[1], False)
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = self.point_list + other.point_list
                return True, 3
        if self.point_list[-1].dist(other.point_list[-1]) <= distance_tolerance:
            algaeLineString2D.log.debug('Almost touching case 4 two lines join at %r.' % self.point_list[-1])
            azm1 = self.point_list[-2].azimuth(self.point_list[-1], False)
            azm2 = other.point_list[-1].azimuth(other.point_list[-2], False)
            if self.same_direction(azm1, azm2, azimuth_tolerance):
                algaeLineString2D.log.debug('Joining lines.')
                self.point_list = self.point_list + other.point_list[::-1]
                return True, 4
        return False, 0

    def extend(self, distance):
    #------------------------------------------------------------------------------
        """
        Extend a linestring by a given distance.
        """
        if self.get_num_points() >= 2:
            #
            # ----- add to end
            #
            pt = algaePoint2D.from_point(self.point_list[self.get_num_points() - 1])
            azimuth = self.point_list[self.get_num_points() - 2].azimuth(pt)
            pt.azimuth_move(azimuth, distance)
            self.append(pt)
            #
            # ----- add to front
            #
            pt = algaePoint2D.from_point(self.point_list[0])
            azimuth = self.point_list[1].azimuth(pt)
            pt.azimuth_move(azimuth, distance)
            self.point_list.insert(0, pt)

    def subset(self, start, end):
    #------------------------------------------------------------------------------
        """
        Get a subset of the linestring starting at start and going to end.
        """
        start_found = False
        new_ls = algaeLineString2D()
        if start >= 0 and end <= self.length():
            cur_index = 0
            total_dist = 0.0
            subset_length = float(end) - float(start)
            num_pts = self.get_num_points()
            done = False
            while not done and cur_index < num_pts:
                if not start_found:
                    cur_dist = self.point_list[cur_index].dist(self.point_list[cur_index+1])
                    cur_azim = self.point_list[cur_index].azimuth(self.point_list[cur_index+1])
                else:
                    cur_dist = new_ls.point_list[-1].dist(self.point_list[cur_index])
                    cur_azim = new_ls.point_list[-1].azimuth(self.point_list[cur_index])
                algaeLineString2D.log.debug('cur_dist = %r, cur_azim = %r' % (cur_dist, cur_azim))
                if cur_dist > 0:
                    if total_dist + cur_dist >= start and not start_found:
                        pt = algaePoint2D.from_point(self.point_list[cur_index])
                        pt.azimuth_move(cur_azim, start - total_dist)
                        new_ls.append(pt)
                        start_found = True
                        algaeLineString2D.log.debug('First point added.')
                    elif new_ls.length() + cur_dist < subset_length and start_found:
                        pt = algaePoint2D.from_point(self.point_list[cur_index])
                        new_ls.append(pt)
                        algaeLineString2D.log.debug('Midpoint added.')
                    elif new_ls.length() + cur_dist >= subset_length and start_found:
                        pt = algaePoint2D.from_point(new_ls.point_list[-1])
                        algaeLineString2D.log.debug('Azimuth = %r, Move dist = %r.' % (cur_azim, subset_length - new_ls.length()))
                        pt.azimuth_move(cur_azim, subset_length - new_ls.length())
                        new_ls.append(pt)
                        algaeLineString2D.log.debug('Subset length = %r, num_pts = %r.' % (new_ls.length(), new_ls.get_num_points()))
                        done = True
                if not done:
                    total_dist += cur_dist
                    cur_index += 1
            if not start_found:
                algaeLineString2D.log.error('Start point not found in subset().')
            if not done:
                algaeLineString2D.log.error('End point not found in subset().')
        return new_ls

    def rotate_about_origin(self, azimuth):
    #------------------------------------------------------------------------------
        """
        Rotate the line about the origin, azimuth is specified in degrees
        clockwise from north.
        """
        for pt in self.point_list:
            pt.rotate_about_origin(azimuth)

    def shift(self, pt_shift):
    #------------------------------------------------------------------------------
        """
        Shift the line.
        """
        for pt in self.point_list:
            pt.shift(pt_shift)

    def close(self):
    # ------------------------------------------------------------------------------
        """
        Close a line if it's not already closed.
        """
        if self.get_num_points() > 0:
            if self.point_list[0] != self.point_list[-1]:
                self.append(algaePoint2D(self.point_list[0].x, self.point_list[0].y))



