<!DOCTYPE html>
<html>
<head>
    <title>Smart Food Search</title>

    <style>
        body { font-family: Arial; }

        #searchBox {
            width: 300px;
            padding: 10px;
        }

        #suggestions {
            border: 1px solid #ddd;
            width: 320px;
            position: absolute;
            background: white;
        }

        .item {
            padding: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .item:hover {
            background: #f2f2f2;
        }

        .item img {
            width: 40px;
            height: 40px;
            border-radius: 5px;
        }

        #results div {
            border: 1px solid #ddd;
            padding: 10px;
            margin: 8px;
        }
    </style>
</head>

<body>

<h2>🍔 Smart Food Search</h2>

<input type="text" id="searchBox" placeholder="Search food..." onkeyup="debouncedSearch()">

<div id="suggestions"></div>
<div id="results"></div>

<script src="assets/js/db.js"></script>

</body>
</html>