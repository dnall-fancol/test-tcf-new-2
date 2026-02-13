<div>
    <form action="index.php?view=GlobalList" method="post">
        <div>
            <p style="">Please select a CY <b>OR</b> enter project codes.</p>
        </div>
        <div>
            <label for="cy">CY</label>
            <select name="settings[cy]" id="cy">
                <option value=""></option>
                <?php
                $curYr = (int)date('y');
                $endYr = $curYr + 2;

                for ($i = 10; $i <= $endYr; $i++) {
                    echo "<option value='{$i}'>{$i}</option>";
                }
                ?>
            </select>
        </div>
        <div>
            <label for="projects">Projects (one per line)</label>
            <textarea name="settings[projects]" id="projects" rows="5"></textarea>
        </div>
        <div>
            <label for="active">Active Status</label>
            <select name="settings[active]">
                <option value="active">
                    Active
                </option>
                <option value="inactive">
                    Inactive
                </option>
                <option value="either">
                    Either
                </option>
            </select>
        </div>

        <div>
            <label for="shipped_product">Shipped Status</label>
            <select name="settings[shipped_product]">
                <option value="unshipped">
                    Unshipped
                </option>
                <option value="shipped">
                    Shipped
                </option>
                <option value="either">
                    Either
                </option>
            </select>
        </div>
        <div style="margin-top: 20px;">
            <input type="hidden" name="generator" value="RRDGlobalListGenerator">
            <input type="submit" value="Request Global List" name="requestReport">
        </div>
    </form>
</div>