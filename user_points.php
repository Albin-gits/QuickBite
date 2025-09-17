<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - Loyalty Points</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #FF8C42;
            --primary-light: #FFA66C;
            --primary-dark: #E6732B;
            --secondary: #2E4057;
            --secondary-light: #3D526D;
            --light: #f8f9fa;
            --lighter: #f0f2f5;
            --dark: #343a40;
            --darker: #212529;
            --success: #28a745;
            --success-light: #34ce57;
            --danger: #dc3545;
            --danger-light: #e4606d;
            --warning: #ffc107;
            --info: #17a2b8;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
            --border-radius: 8px;
            --border-radius-lg: 12px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            
            min-height: 100vh;
        }
        
        .points-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 2rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: var(--secondary);
            margin-bottom: 1rem;
        }
        
        .points-card {
            background: linear-gradient(135deg, var(--secondary), #3a516e);
            color: white;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .points-balance {
            font-size: 3rem;
            font-weight: bold;
            margin: 1rem 0;
            color: var(--primary);
        }
        
        .points-value {
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
        }
        
        .progress-container {
            margin: 2rem 0;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .progress-bar {
            height: 10px;
            background-color: #eee;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background-color: var(--primary);
            transition: width 1s ease-in-out;
        }
        
        .milestone-markers {
            position: relative;
            height: 20px;
            margin-top: 5px;
        }
        
        .milestone-marker {
            position: absolute;
            width: 2px;
            height: 15px;
            background-color: rgba(255,255,255,0.5);
            transform: translateX(-50%);
        }
        
        .milestone-label {
            position: absolute;
            transform: translateX(-50%);
            font-size: 0.8rem;
            color: rgba(255,255,255,0.8);
            top: 100%;
            margin-top: 5px;
        }
        
        .points-history h2 {
            color: var(--secondary);
            margin-bottom: 1.5rem;
        }
        
        .history-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .history-table th, .history-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .history-table th {
            color: var(--secondary);
            font-weight: 500;
        }
        
        .points-earned {
            color: var(--success);
            font-weight: bold;
        }
        
        .points-redeemed {
            color: var(--danger);
            font-weight: bold;
        }
        
        .points-bonus {
            color: var(--warning);
            font-weight: bold;
        }
        
        .loading {
            text-align: center;
            padding: 2rem;
            color: var(--gray);
        }
        
        .loading i {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        
        .error-message {
            background-color: var(--danger-light);
            color: white;
            padding: 1rem;
            border-radius: var(--border-radius);
            margin: 1rem 0;
            text-align: center;
        }
        
        @media (max-width: 600px) {
            .points-container {
                padding: 1.5rem;
            }
            
            .points-card {
                padding: 1.5rem;
            }
            
            .points-balance {
                font-size: 2.5rem;
            }
            
            .history-table th, .history-table td {
                padding: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="points-container">
        <div class="page-header">
            <h1>Loyalty Points</h1>
            <p>Earn points with every order and track your rewards progress</p>
        </div>
        
        <div id="pointsCard" class="points-card">
            <h2>Your Points Balance</h2>
            <div id="pointsBalance" class="points-balance">0</div>
            <div id="pointsValue" class="points-value">₹0 worth of rewards</div>
            
            <div class="progress-container">
                <div class="progress-label">
                    <span>0 points</span>
                    <span id="nextRewardText">500 points to next reward</span>
                </div>
                <div class="progress-bar">
                    <div id="progressFill" class="progress-fill" style="width: 0%"></div>
                </div>
                <div class="milestone-markers">
                    <div class="milestone-marker" style="left: 20%"></div>
                    <div class="milestone-marker" style="left: 40%"></div>
                    <div class="milestone-marker" style="left: 60%"></div>
                    <div class="milestone-marker" style="left: 80%"></div>
                    <div class="milestone-marker" style="left: 100%"></div>
                    <div class="milestone-label" style="left: 20%">100</div>
                    <div class="milestone-label" style="left: 40%">200</div>
                    <div class="milestone-label" style="left: 60%">300</div>
                    <div class="milestone-label" style="left: 80%">400</div>
                    <div class="milestone-label" style="left: 100%">500</div>
                </div>
            </div>
        </div>
        
        <div class="points-history">
            <h2>Points History</h2>
            <div id="historyLoading" class="loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Loading your points history...</p>
            </div>
            <div id="historyError" class="error-message" style="display: none;">
                <i class="fas fa-exclamation-triangle"></i>
                <p>Failed to load points history. Please try again later.</p>
            </div>
            <table id="historyTable" class="history-table" style="display: none;">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Points</th>
                    </tr>
                </thead>
                <tbody id="historyBody">
                    <!-- Points history will be loaded here -->
                </tbody>
            </table>
        </div>
    </div>

    <script>
    // Global variables for points management
    let currentPoints = 0;
    let pointsInitialized = false;
    
    // Initialize points page (SPA approach)
    function initPointsPage() {
        console.log('Points page initialized');
        
        // Only initialize once
        if (pointsInitialized) {
            console.log('Points page already initialized');
            return;
        }
        
        // Load initial data
        loadPointsData();
        
        pointsInitialized = true;
    }
    
    // Clean up when leaving the page (for SPA)
    function cleanupPointsPage() {
        console.log('Cleaning up points page');
        pointsInitialized = false;
    }
    
    // Load points data
    function loadPointsData() {
        // Show loading state
        document.getElementById('pointsBalance').textContent = '...';
        document.getElementById('pointsValue').textContent = 'Loading...';
        document.getElementById('progressFill').style.width = '0%';
        document.getElementById('nextRewardText').textContent = 'Loading...';
        
        // Fetch points data from server
        fetch('get_points_data.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentPoints = data.points_balance;
                    updatePointsDisplay();
                    loadPointsHistory();
                } else {
                    showPointsError('Failed to load points data');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showPointsError('Failed to load points data');
            });
    }
    
    // Update points display
    function updatePointsDisplay() {
        const pointsBalance = document.getElementById('pointsBalance');
        const pointsValue = document.getElementById('pointsValue');
        const progressFill = document.getElementById('progressFill');
        const nextRewardText = document.getElementById('nextRewardText');
        
        pointsBalance.textContent = currentPoints;
        pointsValue.textContent = `₹${(currentPoints * 0.10).toFixed(2)} worth of rewards`;
        
        // Update progress bar - FIXED CALCULATION
        const milestones = [100, 200, 400, 500];
let nextMilestone = milestones.find(m => points < m);
let pointsToNext = nextMilestone ? nextMilestone - points : 0;

progressFill.style.width = `${Math.min((points / (nextMilestone || 500)) * 100, 100)}%`;
nextRewardText.textContent = nextMilestone
    ? `${pointsToNext} points to next reward`
    : 'You reached the maximum milestone!';
    }
    
    // Load points history
    function loadPointsHistory() {
        const historyLoading = document.getElementById('historyLoading');
        const historyError = document.getElementById('historyError');
        const historyTable = document.getElementById('historyTable');
        
        historyLoading.style.display = 'block';
        historyError.style.display = 'none';
        historyTable.style.display = 'none';
        
        fetch('get_points_history.php')
            .then(response => response.json())
            .then(data => {
                historyLoading.style.display = 'none';
                
                if (data.success && data.history.length > 0) {
                    historyTable.style.display = 'table';
                    populateHistoryTable(data.history);
                } else {
                    historyError.style.display = 'block';
                    historyError.innerHTML = '<i class="fas fa-info-circle"></i><p>No points history found</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                historyLoading.style.display = 'none';
                historyError.style.display = 'block';
            });
    }
    
    // Populate history table
    function populateHistoryTable(history) {
        const historyBody = document.getElementById('historyBody');
        historyBody.innerHTML = '';
        
        history.forEach(transaction => {
            const row = document.createElement('tr');
            
            const dateCell = document.createElement('td');
            dateCell.textContent = new Date(transaction.created_at).toLocaleDateString();
            
            const descCell = document.createElement('td');
            descCell.textContent = transaction.description || 
                (transaction.transaction_type === 'earned' ? 'Points earned' : 'Points redeemed');
            
            const pointsCell = document.createElement('td');
            
            // Format points based on transaction type from your database
            if (transaction.transaction_type === 'earned') {
                pointsCell.textContent = `+${transaction.points_value}`;
                // Add appropriate class
                if (transaction.description && transaction.description.toLowerCase().includes('bonus')) {
                    pointsCell.className = 'points-bonus';
                } else {
                    pointsCell.className = 'points-earned';
                }
            } else {
                pointsCell.textContent = `-${transaction.points_value}`;
                pointsCell.className = 'points-redeemed';
            }
            
            row.appendChild(dateCell);
            row.appendChild(descCell);
            row.appendChild(pointsCell);
            
            historyBody.appendChild(row);
        });
    }
    
    function showPointsError(message) {
        const pointsCard = document.getElementById('pointsCard');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i><p>${message}</p>`;
        
        pointsCard.appendChild(errorDiv);
    }
    
    // Initialize the page when loaded
    document.addEventListener('DOMContentLoaded', initPointsPage);
</script>
</body>
</html>