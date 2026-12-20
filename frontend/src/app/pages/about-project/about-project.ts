import { Component } from '@angular/core';
import { MatCardModule } from '@angular/material/card';
import { MatButtonModule } from '@angular/material/button';
import { environment } from '@environments/environment';
import { ContentCardShell } from '@shared/ui/wrappers/content-card-shell/content-card-shell';

@Component({
  imports: [ContentCardShell, MatCardModule, MatButtonModule],
  selector: 'app-about-project',
  styleUrl: './about-project.scss',
  templateUrl: './about-project.html',
})
export class AboutProject {
  readonly docsUrl: string = environment.docsUrl;
}
