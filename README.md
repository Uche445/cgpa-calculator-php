**CGPA Calculator (PHP)**

A PHP web application that computes a student's semester GPA and overall CGPA on a 5.0 grading scale, based on Trinity University, Lagos.

Live demo

https://uzoma.infinityfree.io/?i=1

Hosted on InfinityFree.

**Features**

- Add as many courses as needed, grouped by year and semester
- Calculates GPA for each semester and the overall CGPA
- Shows the degree classification (First Class to Pass)
- Server-side validation of course units and scores
- Output escaping to prevent XSS
- Printable result page
- Responsive layout that works on phones

How it works

1. Enter the student's name (matric number is optional).
2. Add each course with its code, units and score (0 to 100).
3. Click **Calculate CGPA**.

Each score is converted to a grade point, multiplied by the course units to get quality points, and the CGPA is:

```
CGPA = total quality points / total units
```

**Grading scale**

| Score | Grade | Points |
|--------|-------|--------|
| 70-100 | A | 5 |
| 60-69 | B | 4 |
| 50-59 | C | 3 |
| 45-49 | D | 2 |
| 40-44 | E | 1 |
| 0-39 | F | 0 |

| CGPA | Class |
|-----------|--------------------|
| 4.50-5.00 | First Class |
| 3.50-4.49 | Second Class Upper |
| 2.40-3.49 | Second Class Lower |
| 1.50-2.39 | Third Class |
| 1.00-1.49 | Pass |
| Below 1.00 | Fail |

Tech stack

- PHP 7.4 or later (no framework, no database)
- HTML, CSS and a little vanilla JavaScript

**Run locally**

```bash
php -S localhost:8000
```

Then open http://localhost:8000 in your browser.

**Deploy**

Upload `index.php` to the `htdocs` folder of any PHP hosting account.

Author
Uzoma Uchechukwu
