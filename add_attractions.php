<?php
include('config.php');
include('header.php');

/* Get categories for dropdown */
$categories = $conn->query("SELECT * FROM categories");

if (isset($_POST['submit'])) {

    $stmt = $conn->prepare("INSERT INTO attractions 
    (name, category, description, opening_hours, suggested_duration, latitude, longitude, entry_fee, contact, image_url)
    VALUES (?,?,?,?,?,?,?,?,?,?)");

    $stmt->bind_param("ssssiddsss",
        $_POST['name'],
        $_POST['category'],
        $_POST['description'],
        $_POST['opening_hours'],
        $_POST['suggested_duration'],
        $_POST['latitude'],
        $_POST['longitude'],
        $_POST['entry_fee'],
        $_POST['contact'],
        $_POST['image_url']
    );

    $stmt->execute();

    header("Location: manage_attractions_list.php");
}
?>

<h2>Add Attraction</h2>

<form method="POST">

<input type="text" name="name" placeholder="Name" required><br>

<select name="category">
    <?php while($cat = $categories->fetch_assoc()) { ?>
        <option value="<?php echo $cat['name']; ?>">
            <?php echo $cat['name']; ?>
        </option>
    <?php } ?>
</select><br>

<textarea name="description" placeholder="Description"></textarea><br>

<input type="text" name="opening_hours" placeholder="Opening Hours"><br>

<input type="number" name="suggested_duration" placeholder="Duration"><br>

<input type="text" name="latitude" placeholder="Latitude"><br>

<input type="text" name="longitude" placeholder="Longitude"><br>

<input type="text" name="entry_fee" placeholder="Entry Fee"><br>

<input type="text" name="contact" placeholder="Contact"><br>

<input type="text" name="image_url" placeholder="Image URL"><br>

<button name="submit">Save</button>

</form>

</div>
</body>
</html>
