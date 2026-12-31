#!/usr/bin/env python3
"""
Test runner wrapper for Ernest Gateway Standalone Mailer CLI & Library.
Executes tests/test_mailer.py test suite.
"""

import os
import sys
import unittest

GATEWAY_ROOT = os.path.dirname(os.path.abspath(__file__))
if GATEWAY_ROOT not in sys.path:
    sys.path.insert(0, GATEWAY_ROOT)

from tests.test_mailer import TestMailer

if __name__ == "__main__":
    unittest.main()
