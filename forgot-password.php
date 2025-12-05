<!-- In the security questions form section -->
<div class="form-group">
    <label><?php echo htmlspecialchars($user['question1']); ?></label>
    <?php 
    switch($user['type1']) {
        case 'boolean':
            echo '<select name="answer1" required>
                    <option value="">Select Yes or No</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>';
            break;
        case 'number':
            echo '<input type="number" name="answer1" placeholder="Enter a number" required>';
            break;
        default: // text/string
            echo '<input type="text" name="answer1" placeholder="Enter your answer" required>';
    }
    ?>
</div>

<!-- Repeat for question 2 and 3 -->
<div class="form-group">
    <label><?php echo htmlspecialchars($user['question2']); ?></label>
    <?php 
    switch($user['type2']) {
        case 'boolean':
            echo '<select name="answer2" required>
                    <option value="">Select Yes or No</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>';
            break;
        case 'number':
            echo '<input type="number" name="answer2" placeholder="Enter a number" required>';
            break;
        default:
            echo '<input type="text" name="answer2" placeholder="Enter your answer" required>';
    }
    ?>
</div>

<div class="form-group">
    <label><?php echo htmlspecialchars($user['question3']); ?></label>
    <?php 
    switch($user['type3']) {
        case 'boolean':
            echo '<select name="answer3" required>
                    <option value="">Select Yes or No</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>';
            break;
        case 'number':
            echo '<input type="number" name="answer3" placeholder="Enter a number" required>';
            break;
        default:
            echo '<input type="text" name="answer3" placeholder="Enter your answer" required>';
    }
    ?>
</div>