
<?php include "templates/include/header.php" ?>
<?php include "templates/admin/include/header.php" ?>

<h1>Subcategories</h1>

<?php if (isset($results['errorMessage'])) { ?>
    <div class="errorMessage">
        <?php echo $results['errorMessage'] ?>
    </div>
<?php } ?>

<?php if (isset($results['statusMessage'])) { ?>
    <div class="statusMessage">
        <?php echo $results['statusMessage'] ?>
    </div>
<?php } ?>

<table>
    <tr>
        <th>Subcategory</th>
        <th>Category</th>
    </tr>

    <?php foreach ($results['subcategories'] as $subcategory) { ?>
        <tr onclick="location='admin.php?action=editSubcategory&amp;subcategoryId=<?php echo $subcategory->id ?>'">
            <td>
                <?php echo htmlspecialchars($subcategory->name) ?>
            </td>

            <td>
                <?php echo htmlspecialchars($results['categories'][$subcategory->categoryId]->name) ?>
            </td>
        </tr>
    <?php } ?>
</table>

<p><?php echo $results['totalRows'] ?> subcategories in total.</p>

<p>
    <a href="admin.php?action=newSubcategory">
        Add a New Subcategory
    </a>
</p>

<?php include "templates/include/footer.php" ?>
