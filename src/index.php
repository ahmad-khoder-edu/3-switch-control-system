<?php
function getSwitches() {
    $file = 'switches.json';
    if (file_exists($file)) {
        $data = file_get_contents($file);
        return json_decode($data, true);
    }
    return ['switch1' => false, 'switch2' => false, 'switch3' => false];
}

function saveSwitches($switches) {
    $file = 'switches.json';
    file_put_contents($file, json_encode($switches, JSON_PRETTY_PRINT));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['switch']) && isset($input['state'])) {
        $switches = getSwitches();
        $switches[$input['switch']] = $input['state'];
        saveSwitches($switches);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'switches' => $switches]);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit;
    }
}

if ($method === 'GET' && isset($_GET['api'])) {
    header('Content-Type: application/json');
    echo json_encode(getSwitches());
    exit;
}

$switches = getSwitches();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Switch Control System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <h1>Switch Control System</h1>
        
        <div class="switch-container">
            <div class="switch">
                <label class="switch-label">Switch 1</label>
                <div class="toggle <?php echo $switches['switch1'] ? 'on' : ''; ?>" data-switch="switch1">
                    <div class="toggle-slider"></div>
                </div>
            </div>
            
            <div class="switch">
                <label class="switch-label">Switch 2</label>
                <div class="toggle <?php echo $switches['switch2'] ? 'on' : ''; ?>" data-switch="switch2">
                    <div class="toggle-slider"></div>
                </div>
            </div>
            
            <div class="switch">
                <label class="switch-label">Switch 3</label>
                <div class="toggle <?php echo $switches['switch3'] ? 'on' : ''; ?>" data-switch="switch3">
                    <div class="toggle-slider"></div>
                </div>
            </div>
        </div>
        
        <div class="status" id="status">
            Click any switch to toggle its state
        </div>
    </div>

    <script>
        document.querySelectorAll('.toggle').forEach(toggle => {
            toggle.addEventListener('click', function() {
                const switchName = this.dataset.switch;
                const currentState = this.classList.contains('on');
                const newState = !currentState;
                
                fetch('./index.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        switch: switchName,
                        state: newState
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.classList.toggle('on');
                        updateStatus();
                    } else {
                        document.getElementById('status').textContent = 'Error updating switch';
                    }
                })
                .catch(error => {
                    document.getElementById('status').textContent = 'Network error';
                });
            });
        });
        
        function updateStatus() {
            fetch('./index.php?api=1')
                .then(response => response.json())
                .then(data => {
                    const status = Object.entries(data)
                        .map(([key, value]) => `${key}: ${value ? 'ON' : 'OFF'}`)
                        .join(' | ');
                    document.getElementById('status').textContent = status;
                })
                .catch(error => {
                    document.getElementById('status').textContent = 'Network error';
                });
        }
        
        updateStatus();
        setInterval(updateStatus, 500);
        

        setInterval(() => {
            window.location.reload();
        }, 1500);
    </script>
</body>
</html>
