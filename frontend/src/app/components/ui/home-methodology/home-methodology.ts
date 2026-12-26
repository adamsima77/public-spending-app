import { ChangeDetectionStrategy, Component } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { RouterLink } from '@angular/router';

@Component({
  selector: 'app-home-methodology',
  imports: [MatButtonModule, RouterLink],
  templateUrl: './home-methodology.html',
  styleUrl: './home-methodology.scss',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class HomeMethodology {
  protected readonly steps = [
    {
      title: 'Zdroj',
      text: 'Vychádzame z verejne dostupných vestníkov Úradu pre verejné obstarávanie.',
    },
    {
      title: 'Spracovanie',
      text: 'Nové údaje automaticky stiahneme a upravíme do jednotnej podoby.',
    },
    {
      title: 'Uloženie',
      text: 'Súvisiace informácie prepojíme, aby sa v nich dalo rýchlo vyhľadávať.',
    },
    {
      title: 'Zobrazenie',
      text: 'Výsledky si môžete prezrieť v prehľadných zoznamoch, mapách a grafoch.',
    },
  ];
}
