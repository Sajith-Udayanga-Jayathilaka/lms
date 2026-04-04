<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student ID Cards</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            padding: 10px;
        }
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            max-width: 8.5in;
            margin: 0 auto;
        }
        .id-card {
            width: 3.4in;
            height: 2.13in;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            padding: 12px;
            color: white;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .id-header {
            text-align: center;
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(255,255,255,0.3);
            padding-bottom: 4px;
        }
        .id-content {
            display: flex;
            gap: 12px;
            flex: 1;
            align-items: center;
        }
        .photo-section {
            width: 60px;
            height: 60px;
            background-color: rgba(255,255,255,0.1);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 2px solid rgba(255,255,255,0.3);
            overflow: hidden;
        }
        .photo-section img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 2px;
        }
        .photo-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: rgba(255,255,255,0.6);
        }
        .info-section {
            flex: 1;
            font-size: 10px;
        }
        .info-row {
            margin-bottom: 4px;
        }
        .label {
            font-size: 8px;
            opacity: 0.8;
            font-weight: 600;
        }
        .value {
            font-weight: bold;
            margin-top: 1px;
        }
        .student-id {
            font-size: 11px;
            font-weight: bold;
            background-color: rgba(255,255,255,0.2);
            padding: 2px 4px;
            border-radius: 3px;
            display: inline-block;
            margin-top: 2px;
        }
        @media print {
            body {
                padding: 0;
            }
            .cards-grid {
                gap: 10px;
                padding: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="cards-grid">
        @foreach($students as $student)
            <div class="id-card">
                <div class="id-header">Learning Management System</div>
                <div class="id-content">
                    <div class="photo-section">
                        @if($student->photo_data_uri)
                            <img src="{{ $student->photo_data_uri }}" alt="Student Photo">
                        @else
                            <div class="photo-placeholder">👤</div>
                        @endif
                    </div>
                    <div class="info-section">
                        <div class="info-row">
                            <div class="label">NAME</div>
                            <div class="value">{{ substr($student->name, 0, 18) }}</div>
                        </div>
                        <div class="info-row">
                            <div class="label">ID</div>
                            <div class="student-id">{{ $student->student_id }}</div>
                        </div>
                        @if($student->department)
                        <div class="info-row">
                            <div class="label">DEPT</div>
                            <div class="value">{{ substr($student->department, 0, 12) }}</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>


