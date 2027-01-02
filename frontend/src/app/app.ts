import { Component, inject, signal, type WritableSignal } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { ExportPolling } from '@shared/services/exports/export-polling/export-polling';

@Component({
  imports: [RouterOutlet],
  selector: 'app-root',
  styleUrl: './app.css',
  templateUrl: './app.html',
})
export class App {
  protected readonly title: WritableSignal<string> = signal('frontend');
  private readonly exportPolling = inject(ExportPolling);
}
