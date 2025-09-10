#!/usr/bin/env python3
"""
Test script to run multiple polling cycles to demonstrate offline detection
"""

import subprocess
import time
import sys

def run_poller_cycle(cycle_num):
    """Run a single poller cycle"""
    print(f"\n{'='*60}")
    print(f"RUNNING POLLING CYCLE #{cycle_num}")
    print(f"{'='*60}")
    
    try:
        result = subprocess.run(['python', 'poller.py'], 
                              capture_output=True, 
                              text=True, 
                              timeout=300)  # 5 minute timeout
        
        print("STDOUT:")
        print(result.stdout)
        
        if result.stderr:
            print("STDERR:")
            print(result.stderr)
        
        return result.returncode == 0
    
    except subprocess.TimeoutExpired:
        print("❌ Poller cycle timed out")
        return False
    except Exception as e:
        print(f"❌ Error running poller: {e}")
        return False

def main():
    """Run multiple polling cycles"""
    cycles = 5
    delay = 2  # seconds between cycles
    
    print(f"Running {cycles} polling cycles with {delay}s delay between cycles")
    print("This will demonstrate offline device detection and skipping behavior")
    
    for i in range(1, cycles + 1):
        success = run_poller_cycle(i)
        
        if not success:
            print(f"❌ Cycle {i} failed")
        else:
            print(f"✅ Cycle {i} completed")
        
        if i < cycles:
            print(f"\nWaiting {delay} seconds before next cycle...")
            time.sleep(delay)
    
    print(f"\n{'='*60}")
    print("ALL CYCLES COMPLETED")
    print(f"{'='*60}")

if __name__ == "__main__":
    main()