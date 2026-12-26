import { ChangeDetectionStrategy, Component } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { RouterLink } from '@angular/router';

@Component({
  selector: 'app-home-contact',
  imports: [MatButtonModule, RouterLink],
  templateUrl: './home-contact.html',
  styleUrl: './home-contact.scss',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class HomeContact {}
