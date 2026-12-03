  <!-- Shared footer: include "footer.inc" just before </body>. -->
  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-columns">
        <div>
          <a href="index.php" class="Edbridge">
            <span class="brand-logo"><img src="images/logo.webp" alt="" width="1024" height="1024" loading="lazy"></span>
            <span>Edbridge</span>
          </a>
          <p class="footer-tagline">Learn a language. Open a world.</p>
        </div>

        <section aria-labelledby="project-links-heading">
          <h3 id="project-links-heading">Project</h3>
          <ul>
            <li><a href="https://soulknightprequel15.atlassian.net/jira/software/projects/CGW/boards/3?filter=&amp;groupBy=none">Jira board</a></li>
            <li><a href="https://github.com/nguyenquocan0606/cos10026_web_part-2">GitHub repository</a></li>
            <li><a href="https://nguyenquocan0606.github.io/cos10026_web/">Live site (Part 1)</a></li>
          </ul>
        </section>

        <section aria-labelledby="quick-links-heading">
          <h3 id="quick-links-heading">Quick links</h3>
          <ul>
            <li><a href="jobs.php">Explore jobs</a></li>
            <li><a href="apply.php">Apply for a role</a></li>
            <li><a href="about.php#members-heading">Meet the team</a></li>
            <li><a href="mailto:careers@edbridge.example">careers@edbridge.example</a></li>
            <li><a href="manage.php">Manager login</a></li>
          </ul>
        </section>
      </div>

      <section aria-labelledby="credits-heading">
        <h3 id="credits-heading">GenAI sources and credits</h3>
        <p>Part 1: <a href="https://openai.com/codex/">OpenAI Codex</a> assisted with drafting and editing webpage content and CSS logo cropping. The <a href="images/logo.webp">Edbridge logo and brand intro video</a> were generated using Gemini Argon and supplied by the team.</p>
        <p>Part 2: <a href="https://www.anthropic.com/claude">Claude</a> (Anthropic) assisted with the CSRF protection on the login and manager forms; the manager page features (full EOI details, partial name search, status filter, summary statistics, Post/Redirect/Get messages and automatic logout after inactivity); the clickable job cards on the home page; and fixing CSS colour variables (adding the missing danger and table header colours and correcting broken variable references). The AI output was later evaluated and tested before it was merged. Team details and task information were supplied by W3bb.</p>
      </section>

      <p class="footer-copyright">&copy; 2026 Edbridge &mdash; a fictional company created by W3bb for the COS10026 Web Technology Project, Swinburne University of Technology.</p>
    </div>
  </footer>
