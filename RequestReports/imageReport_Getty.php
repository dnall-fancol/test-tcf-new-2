<?php

$jsonUrl = 'http://toppscardfactory.rex3.com/api/cumulusListProjectCategories.php';
$data = array();
$categories = array();
$years = array();
$projects = array();

function loadJsonData($url) {
    $context = stream_context_create(array(
        'http' => array(
            'method' => 'GET',
            'timeout' => 30,
            'user_agent' => 'Mozilla/5.0 (compatible; PHP Data Loader)',
            'header' => array(
                'Accept: application/json',
                'Content-Type: application/json'
            )
        )
    ));

    $jsonData = @file_get_contents($url, false, $context);

    if ($jsonData === false) {
        throw new Exception("Failed to load data from CF.");
    }

    $data = json_decode($jsonData, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON response: " . json_last_error_msg());
    }

    return $data;
}

function extractYear($code) {
    $firstTwo = substr($code, 0, 2);
    if (ctype_digit($firstTwo)) {
        return '20' . $firstTwo;
    }
    return null;
}

function processData($data) {
    $categories = array();
    $years = array();
    $projects = array();

    foreach ($data as $item) {
        if (!isset($item['code']) || !isset($item['category'])) {
            continue;
        }

        $code = $item['code'];
        $category = $item['category'];

        if (!in_array($category, $categories)) {
            $categories[] = $category;
        }

        $year = extractYear($code);
        if ($year && !in_array($year, $years)) {
            $years[] = $year;
        }

        $projects[] = array(
            'code' => $code,
            'category' => $category,
            'year' => $year
        );
    }

    sort($categories);
    rsort($years);

    return array(
        'categories' => $categories,
        'years' => $years,
        'projects' => $projects
    );
}

try {
    $rawData = loadJsonData($jsonUrl);
    $processedData = processData($rawData);
    $categories = $processedData['categories'];
    $years = $processedData['years'];
    $projects = $processedData['projects'];
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Getty Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }

        .form-container {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
            display: inline-block;
            width: 100%;
            max-width: 600px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }

        select, button {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        #projects {
            height: 200px;
            overflow-y: auto;
        }

        button {
            background-color: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            margin-top: 10px;
            font-weight: bold;
        }

        button:hover {
            background-color: #0056b3;
        }

        button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        .error {
            color: #dc3545;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .info {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .loading-container {
            text-align: center;
            padding: 40px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #007bff;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-text {
            font-size: 16px;
            color: #666;
            font-weight: bold;
        }

        .report-status {
            margin-top: 20px;
            padding: 15px;
            border-radius: 4px;
            text-align: center;
            display: none;
        }

        .report-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .report-error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .report-generating {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }

        .download-link {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 16px;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
        }

        .download-link:hover {
            background-color: #218838;
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Getty Report</h1>

    <div id="loadingIndicator" class="loading-container">
        <div class="spinner"></div>
        <div class="loading-text">Loading projects...</div>
    </div>

    <div id="contentArea" style="display: none;">
        <?php if (isset($error)): ?>
            <div class="error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php else: ?>
            <div class="info">
                Loaded <?php echo count($projects); ?> projects from <?php echo count($categories); ?> categories.
            </div>

            <div class="form-container">
                <form id="filterForm" method="POST" action="imageReport_Generate_Getty.php">
                    <div class="form-group">
                        <label for="category">Categories:</label>
                        <select id="category" name="category">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category); ?>">
                                    <?php echo htmlspecialchars($category); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="year">Years:</label>
                        <select id="year" name="year" disabled>
                            <option value="">-- Select Year --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="projects">Projects:</label>
                        <select id="projects" name="projects[]" multiple size="10" disabled>
                        </select>
                    </div>

                    <button type="submit" id="generateReport" disabled>Generate Report</button>
                </form>
            </div>
        <?php endif; ?>        
        <div id="reportMessage" class="report-generating"></div>
        <div id="reportStatus" class="report-status"></div>
        <div id="reportSpinner" class=""></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('loadingIndicator').style.display = 'none';
        document.getElementById('contentArea').style.display = 'block';
    });

    <?php if (!isset($error)): ?>
    const projectsData = <?php echo json_encode($projects); ?>;
    const allYears = <?php echo json_encode($years); ?>;

    const categorySelect = document.getElementById('category');
    const yearSelect = document.getElementById('year');
    const projectsSelect = document.getElementById('projects');
    const generateButton = document.getElementById('generateReport');

    categorySelect.addEventListener('change', onCategoryChange);
    yearSelect.addEventListener('change', onYearChange);
    projectsSelect.addEventListener('change', onProjectsChange);

    function onCategoryChange() {
        const selectedCategory = categorySelect.value;

        yearSelect.innerHTML = '<option value="">-- Select Year --</option>';
        yearSelect.disabled = true;
        projectsSelect.innerHTML = '';
        projectsSelect.disabled = true;
        generateButton.disabled = true;

        if (selectedCategory) {
            //-- Filter years for selected category
            const categoryYears = [...new Set(
                projectsData
                    .filter(project => project.category === selectedCategory && project.year)
                    .map(project => project.year)
            )].sort((a, b) => b - a);

            //-- Populate year dropdown
            categoryYears.forEach(year => {
                const option = document.createElement('option');
                option.value = year;
                option.textContent = year;
                yearSelect.appendChild(option);
            });

            yearSelect.disabled = false;

            updateProjectsList(selectedCategory, '');
        }
    }

    function onYearChange() {
        const selectedCategory = categorySelect.value;
        const selectedYear = yearSelect.value;

        if (selectedCategory) {
            updateProjectsList(selectedCategory, selectedYear);
        }
    }

    function updateProjectsList(category, year) {
        projectsSelect.innerHTML = '';

        //-- Filter projects based on category and year
        // const filteredProjects = projectsData.filter(project => {
        //     const matchesCategory = project.category === category;
        //     const matchesYear = !year || project.year === year;
        //     return matchesCategory && matchesYear;
        // });

        const filteredProjects = projectsData
            .filter(project => {
                const matchesCategory = project.category === category;
                const matchesYear = !year || project.year === year;
                return matchesCategory && matchesYear;
        }).sort((a, b) => a.code.localeCompare(b.code, undefined, { sensitivity: 'base' }));

        //-- Populate projects dropdown
        filteredProjects.forEach(project => {
            const option = document.createElement('option');
            option.value = project.code;
            option.textContent = project.code;
            projectsSelect.appendChild(option);
        });

        projectsSelect.disabled = false;
        onProjectsChange();
    }

    function onProjectsChange() {
        const selectedProjects = Array.from(projectsSelect.selectedOptions);
        generateButton.disabled = selectedProjects.length === 0;
    }

    document.getElementById('filterForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const selectedProjects = Array.from(projectsSelect.selectedOptions);
        const reportStatus = document.getElementById('reportStatus');
        const reportMessage = document.getElementById('reportMessage');
        const reportSpinner = document.getElementById('reportSpinner');

        if (selectedProjects.length === 0) {
            showReportStatus('error', 'Please select at least one project.');
            return false;
        }

        showReportStatus('generating', 'Generating report, please wait...');
        reportSpinner.style.display = 'block';
        generateButton.disabled = true;
        generateButton.textContent = 'Generating...';

        const formData = new FormData(this);

        fetch('imageReport_Generate_Getty.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                reportSpinner.style.display = 'none';
                generateButton.disabled = false;
                generateButton.textContent = 'Generate Report';

                if (data.success) {
                    const message = `Report generated successfully! ${data.record_count} records exported.`;
                    const downloadLink = `<a href="${data.download_url}" class="download-link" download="${data.filename}">Download Report</a>`;
                    showReportStatus('success', message + '<br>' + downloadLink);

                    if (data.email_sent) {
                        reportMessage.innerHTML += '<br><small>Report has been sent via email.</small>';
                    }
                } else {
                    showReportStatus('error', 'Error: ' + data.message);
                }
            })
            .catch(error => {
                reportSpinner.style.display = 'none';
                generateButton.disabled = false;
                generateButton.textContent = 'Generate Report';
                showReportStatus('error', 'Network error: ' + error.message);
            });
    });

    function showReportStatus(type, message) {
        const reportStatus = document.getElementById('reportStatus');
        const reportMessage = document.getElementById('reportMessage');

        reportStatus.className = 'report-status report-' + type;
        if(type == 'success') {
            reportStatus.innerHTML = message;
        } else {
            reportMessage.innerHTML = message;
        }
        
        reportStatus.style.display = 'block';
    }
    <?php endif; ?>
</script>
</body>
</html>